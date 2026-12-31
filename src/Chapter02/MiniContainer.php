<?php

declare(strict_types=1);

namespace App\Chapter02;

use App\Chapter02\Exception\CircularDependencyException;
use App\Chapter02\Exception\ContainerException;
use App\Chapter02\Exception\NotInstantiableException;
use App\Chapter02\Exception\UnresolvableParameterException;
use Closure;
use InvalidArgumentException;
use LogicException;
use ReflectionClass;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;

/**
 * Pure PHP で実装するミニ DI コンテナ（オートワイヤリング + メソッドインジェクション）。
 *
 * 1. バインディング管理:
 *    - `bind`: 毎回新しいインスタンスを生成する登録
 *    - `singleton`: 初回のみ生成し、以降は同じインスタンスを共有する登録
 *    - `instance`: 生成済みの既存オブジェクトをそのまま登録
 * 2. オートワイヤリング (`make`):
 *    - `ReflectionClass` でコンストラクタを検査し、引数を再帰的に解決する
 *    - 解決中の型スタック (`array<string, true>` または `list<string>`) を管理し、循環参照を検知する
 *      （重要: try / finally で必ずスタックから外すこと！）
 * 3. 引数解決の優先順位:
 *    - 1. 実行時に渡された `$parameters`（名前一致）
 *    - 2. コンテナによる型ヒント解決（`ReflectionNamedType` かつ `!$type->isBuiltin()`）
 *    - 3. デフォルト値（`$parameter->isDefaultValueAvailable()`）
 *    - いずれも不可なら `UnresolvableParameterException`
 * 4. シングルトン × パラメータ付き `make()` のガード:
 *    - すでにインスタンス化済みの singleton に対して `$parameters !== []` で呼ばれたら例外を送出する
 * 5. メソッドインジェクション (`call`):
 *    - `[object|class-string, method]` および `Closure`（`ReflectionMethod` / `ReflectionFunction`）に対応
 *    - メソッド引数を上記優先順位で解決し、`invokeArgs` / 関数呼び出しで実行結果を返す
 */
final class MiniContainer
{
    /** @var array<string, array{concrete: Closure|string, shared: bool}> */
    private array $bindings = [];

    /**
    * 共有インスタンス（singleton / instance() 登録分）のキャッシュ。
    *
    * @var array<string, object>
    */
    private array $instances = [];

    /**
     * 循環参照検知用の解決中スタック。
     *
     * @var list<string>
     */
    private array $resolvingStack = [];
    
    /**
     * バインディング登録（毎回新規生成）。
     *
     * @param Closure(self, array<string, mixed>): object|class-string|null $concrete
     */
    public function bind(string $abstract, Closure|string|null $concrete = null, bool $shared = false): void
    {
        // $concrete が null の場合は $abstract 自身を concrete として登録する
        $this->bindings[$abstract] = [
            'concrete' => $concrete ?? $abstract,
            'shared' => $shared,
        ];
        unset($this->instances[$abstract]);
    }

    /**
     * シングルトン登録（共有インスタンス）。
     *
     * @param Closure(self, array<string, mixed>): object|class-string|null $concrete
     */
    public function singleton(string $abstract, Closure|string|null $concrete = null): void
    {
        // $this->bind($abstract, $concrete, true) を呼ぶ
        $this->bind($abstract, $concrete, true);
    }

    /**
     * 既存インスタンスを共有インスタンスとして登録する。
     */
    public function instance(string $abstract, object $instance): void
    {
        // $instances[$abstract] に登録する
        $this->instances[$abstract] = $instance;
    }

    /**
     * 指定の型または識別子が明示的に登録されているか判定する。
     */
    public function has(string $abstract): bool
    {
        // bindings または instances に存在するか返す
        return isset($this->bindings[$abstract]) || isset($this->instances[$abstract]);
    }

    /**
     * 依存を解決してインスタンスを返す。
     *
     * @template T of object
     * @param class-string<T>|string $abstract
     * @param array<string, mixed> $parameters
     * @return ($abstract is class-string<T> ? T : object)
     */
    public function make(string $abstract, array $parameters = []): object
    {
        // 1. 共有インスタンスキャッシュ ($this->instances[$abstract]) の確認
        //    - キャッシュが存在し、かつ $parameters !== [] なら ContainerException を送出する
        //    - キャッシュが存在し、$parameters === [] ならそのまま $this->instances[$abstract] を返す
        $hasInstanceCashe = isset($this->instances[$abstract]);
        if ($hasInstanceCashe && $parameters !== []) {
            throw new ContainerException(
                sprintf('Cannot resolve initialized singleton [%s] with parameters.', $abstract)
            );
        }
        if ($hasInstanceCashe && $parameters === []) {
            return $this->instances[$abstract];
        }

        // 2. 解決対象 ($concrete) を決定する
        //    - $this->bindings[$abstract]['concrete'] ?? $abstract
        $concrete = $this->bindings[$abstract]['concrete'] ?? $abstract;

        // 3. インスタンス化
        //    - $concrete instanceof Closure なら $concrete($this, $parameters) を呼ぶ
        //    - そうでなければ $this->build($concrete, $parameters) を呼ぶ
        $instance = $concrete instanceOf Closure ?
            $concrete($this, $parameters) :
            $this->build($concrete, $parameters);

        // 4. shared 登録なら $this->instances[$abstract] に保存する
        //    - $isShared = $this->bindings[$abstract]['shared'] ?? false;
        //    - true ならキャッシュへ保存して返す
        $isShared = $this->bindings[$abstract]['shared'] ?? false;
        if ($isShared) {
            $this->instances[$abstract] = $instance;
        }
        return $instance;
    }

    /**
     * 具象クラスをリフレクションでオートワイヤリングし、インスタンスを生成する。
     *
     * @param array<string, mixed> $parameters
     */
    private function build(string $concrete, array $parameters): object
    {
        // 1. 循環参照チェック (Step 2):
        //    - $this->resolvingStack に $concrete が既に含まれていたら CircularDependencyException を投げる
        //    - $this->resolvingStack[] = $concrete; と積み、try { ... } finally { array_pop($this->resolvingStack); } で必ず戻す
        if (in_array($concrete, $this->resolvingStack, true)) {
            throw CircularDependencyException::fromStack($this->resolvingStack, $concrete);
        }
        
        try {
            $this->resolvingStack[] = $concrete;

            // 2. ReflectionClass の生成とインスタンス化可否チェック:
            //    - !class_exists($concrete) なら NotInstantiableException を投げる
            //    - $reflector = new ReflectionClass($concrete);
            //    - !$reflector->isInstantiable() なら NotInstantiableException を投げる
            if (!class_exists($concrete)) {
                throw new NotInstantiableException(
                    sprintf('Target [%s] is not instantiable.', $concrete)
                );
            }

            $reflector = new ReflectionClass($concrete);
            // 抽象クラスの場合はエラーを投げる
            if (!$reflector->isInstantiable()) {
                throw new NotInstantiableException(
                    sprintf('Target [%s] is not instantiable.', $concrete)
                );
            }

            // 3. コンストラクタ解決:
            //    - $constructor = $reflector->getConstructor();
            //    - null なら return $reflector->newInstance();
            //    - null でないなら $constructor->getParameters() をループして
            //      $this->resolveParameter($parameter, $parameters) で引数を集め、
            //      return $reflector->newInstanceArgs($dependencies);
            $constructor = $reflector->getConstructor();
            if ($constructor === null) {
                return $reflector->newInstance();
            }

            $dependencies = [];
            foreach ($constructor->getParameters() as $parameter) {
                $dependencies[] = $this->resolveParameter($parameter, $parameters);
            }
            return $reflector->newInstanceArgs($dependencies);

        } finally {
            array_pop($this->resolvingStack);
        }
    }

    /**
     * 単一のパラメータを優先順位（明示的引数 -> コンテナ解決 -> デフォルト値）で解決する。
     *
     * @param array<string, mixed> $parameters
     */
    private function resolveParameter(ReflectionParameter $parameter, array $parameters): mixed
    {
        // 1. 明示的 $parameters に $parameter->getName() がキーとして存在するか (array_key_exists):
        //    - あれば $parameters[$name] をそのまま返す（null が明示された場合も有効にするため isset ではなく array_key_exists！）
        $name = $parameter->getName();
        if (array_key_exists($name, $parameters)) {
            return $parameters[$name];
        }

        // 2. コンテナによる型ヒント解決:
        //    - $type = $parameter->getType();
        //    - $type instanceof ReflectionNamedType && !$type->isBuiltin() なら:
        //      - $typeName = $type->getName();
        //      - Step 1: まずは $this->make($typeName) を返す
        //      - Step 2 (発展): もし $parameter->isDefaultValueAvailable() がある場合に、
        //        コンテナが $typeName を解決できなければデフォルト値へフォールバックする設計も検討してみよう
        $type = $parameter->getType();
        if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
            $typeName = $type->getName();
            try { 
                return $this->make($typeName);
            } catch (NotInstantiableException $e){
                if (!$parameter->isDefaultValueAvailable()) {
                    throw $e;
                }
            }
        }

        // 3. デフォルト値フォールバック (Step 2):
        //    - $parameter->isDefaultValueAvailable() なら $parameter->getDefaultValue() を返す
        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }

        // 4. 解決不可 (Step 2):
        //    - UnresolvableParameterException を投げる
        $declaringClass = $parameter->getDeclaringClass()?->getName() ?? 'callable';
        throw new UnresolvableParameterException(
            sprintf('Unresolvable parameter [$%s] in [%s].', $name, $declaringClass)
        );
    }

    /**
     * メソッドまたはクロージャの引数をコンテナで解決して実行する（メソッドインジェクション）。
     *
     * @param callable|array{0: object|class-string, 1: string} $target
     * @param array<string, mixed> $parameters
     */
    public function call(callable|array $target, array $parameters = []): mixed
    {
        // - array の場合は [0] が文字列（class-string）なら $this->make($target[0]) でインスタンス化する
        // - ReflectionMethod / ReflectionFunction を取得して引数を解決・実行する
        if (is_array($target)) {
            $targetObject = is_string($target[0]) ? $this->make($target[0]) : $target[0];
            if (!is_string($target[1])) {
                throw new InvalidArgumentException();
            }
            $reflector = new ReflectionMethod($targetObject, $target[1]);
            $dependencies = [];
            foreach ($reflector->getParameters() as $parameter) {
                $dependencies[] = $this->resolveParameter($parameter, $parameters);
            }
            return $reflector->invokeArgs($targetObject, $dependencies);
        }

        if ($target instanceof Closure || is_callable($target)) {
            $closure = $target instanceof Closure ? $target : $target(...);
            $reflector = new ReflectionFunction($closure);
            $dependencies = [];
            foreach ($reflector->getParameters() as $parameter) {
                $dependencies[] = $this->resolveParameter($parameter, $parameters);
            }
            return $reflector->invokeArgs($dependencies);
        }

        throw new InvalidArgumentException();
    }
}
