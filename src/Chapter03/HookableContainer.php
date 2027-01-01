<?php

declare(strict_types=1);

namespace App\Chapter03;

use App\Chapter02\Exception\CircularDependencyException;
use App\Chapter02\Exception\ContainerException;
use App\Chapter02\Exception\NotInstantiableException;
use App\Chapter02\Exception\UnresolvableParameterException;
use Closure;
use InvalidArgumentException;
use ReflectionClass;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;

/**
 * 第3章：ライフサイクルフック（beforeResolving / resolving / afterResolving / rebinding）を備えた DI コンテナ。
 *
 * 第2章のオートワイヤリング基盤をベースにしています。
 * TODO 箇所を中心に、フック登録・発火・再バインド追従を実装してください。
 */
final class HookableContainer
{
    /** @var array<string, array{concrete: Closure|string, shared: bool}> */
    private array $bindings = [];

    /**
     * 共有インスタンス（singleton / instance() 登録分）のキャッシュ。
     *
     * @var array<string, object>
     */
    private array $instances = [];

    /** @var list<string> */
    private array $resolvingStack = [];

    /**
     * 一度でも解決（make または instance 登録）されたかを追跡するマップ。
     *
     * TODO: rebinding() の発火判定に使うため、解決完了時・instance() 時に true を記録してください。
     *
     * @var array<string, true>
     */
    private array $resolved = [];

    /**
     * TODO: 各種フックコールバックを保持するプロパティを定義してください。
     * - グローバル（全対象）用フック配列
     * - 型指定（クラス名 / インターフェース名キー）用フック配列
     * - rebinding 用フック配列（型名キー）
     */

    /** @var list<Closure(string, array<string, mixed>, self): void> */
    private array $globalBeforeResolvingCallbacks = [];

    /** @var array<string, list<Closure(string, array<string, mixed>, self): void>> */
    private array $beforeResolvingCallbacks = [];

    /** @var list<Closure(object, self): void> */
    private array $globalResolvingCallbacks = [];

    /** @var array<string, list<Closure(object, self): void>> */
    private array $resolvingCallbacks = [];

    /** @var list<Closure(object, self): void> */
    private array $globalAfterResolvingCallbacks = [];

    /** @var array<string, list<Closure(object, self): void>> */
    private array $afterResolvingCallbacks = [];

    /** @var array<string, list<Closure(object): void>> */
    private array $rebindingCallbacks = [];
    

    /**
     * @param Closure(self, array<string, mixed>): object|class-string|null $concrete
     */
    public function bind(string $abstract, Closure|string|null $concrete = null, bool $shared = false): void
    {
        $this->bindings[$abstract] = [
            'concrete' => $concrete ?? $abstract,
            'shared' => $shared,
        ];
        unset($this->instances[$abstract]);

        // (rebinding):
        // すでに $this->resolved[$abstract] が true であれば、
        // 新しく解決したインスタンス（$this->make($abstract)）を引数に rebinding コールバックを発火させる。
        // （注意: 初回登録やまだ一度も解決されていない状態では発火しないこと！）
        if (isset($this->resolved[$abstract]) && isset($this->rebindingCallbacks[$abstract])) {
            $instance = $this->make($abstract);
            foreach ($this->rebindingCallbacks[$abstract] as $callback) {
                $callback($instance);
            }
        }
    }

    /**
     * @param Closure(self, array<string, mixed>): object|class-string|null $concrete
     */
    public function singleton(string $abstract, Closure|string|null $concrete = null): void
    {
        $this->bind($abstract, $concrete, true);
    }

    public function instance(string $abstract, object $instance): void
    {
        $this->instances[$abstract] = $instance;

        // (rebinding):
        // すでに $this->resolved[$abstract] が true（再登録）であれば rebinding コールバックを発火させる。
        // そうでない場合は $this->resolved[$abstract] = true; として解決済み扱いにする。
        if (isset($this->resolved[$abstract]) && isset($this->rebindingCallbacks[$abstract])) {
            foreach ($this->rebindingCallbacks[$abstract] as $callback) {
                $callback($instance);
            }
        }

        $this->resolved[$abstract] = true;
    }

    public function has(string $abstract): bool
    {
        return isset($this->bindings[$abstract]) || isset($this->instances[$abstract]);
    }

    /**
     * 解決開始前フックを登録する。
     *
     * - 引数が Closure のみ（$abstractOrCallback instanceof Closure）ならグローバルフックとして登録
     * - 文字列 + Closure なら特定型（クラス/インターフェース）向けフックとして登録
     *
     * @param (Closure(string, array<string, mixed>, self): void)|string $abstractOrCallback
     * @param (Closure(string, array<string, mixed>, self): void)|null $callback
     */
    public function beforeResolving(Closure|string $abstractOrCallback, ?Closure $callback = null): void
    {
        // グローバル用と型指定用を分けて登録する
        if ($abstractOrCallback instanceof Closure) {
            $this->globalBeforeResolvingCallbacks[] = $abstractOrCallback;
        }

        if (is_string($abstractOrCallback)) {
            if (is_null($callback)) {
                throw new InvalidArgumentException(
                    sprintf('Callback is required when registering a hook for [%s].', $abstractOrCallback)
                );
            }
            $this->beforeResolvingCallbacks[$abstractOrCallback][] = $callback;
        }
    }

    /**
     * インスタンス生成直後フックを登録する。
     *
     * @param (Closure(object, self): void)|string $abstractOrCallback
     * @param (Closure(object, self): void)|null $callback
     */
    public function resolving(Closure|string $abstractOrCallback, ?Closure $callback = null): void
    {
        // グローバル用と型指定用を分けて登録する
        if ($abstractOrCallback instanceof Closure) {
            $this->globalResolvingCallbacks[] = $abstractOrCallback;
        }

        if (is_string($abstractOrCallback)) {
            if (is_null($callback)) {
                throw new InvalidArgumentException(
                    sprintf('Callback is required when registering a hook for [%s].', $abstractOrCallback)
                );
            }
            $this->resolvingCallbacks[$abstractOrCallback][] = $callback;
        }    
    }

    /**
     * 解決完了後フックを登録する。
     *
     * @param (Closure(object, self): void)|string $abstractOrCallback
     * @param (Closure(object, self): void)|null $callback
     */
    public function afterResolving(Closure|string $abstractOrCallback, ?Closure $callback = null): void
    {
        // グローバル用と型指定用を分けて登録する
        if ($abstractOrCallback instanceof Closure) {
            $this->globalAfterResolvingCallbacks[] = $abstractOrCallback;
        }

        if (is_string($abstractOrCallback)) {
            if (is_null($callback)) {
                throw new InvalidArgumentException(
                    sprintf('Callback is required when registering a hook for [%s].', $abstractOrCallback)
                );
            }
            $this->afterResolvingCallbacks[$abstractOrCallback][] = $callback;
        }    
    }

    /**
     * 指定の抽象型が再バインド（bind / instance 上書き）されたときのフックを登録する。
     *
     * @param Closure(object): void $callback
     */
    public function rebinding(string $abstract, Closure $callback): void
    {
        // $abstract ごとにコールバックを登録する
        $this->rebindingCallbacks[$abstract][] = $callback;
    }

    /**
     * @template T of object
     * @param class-string<T>|string $abstract
     * @param array<string, mixed> $parameters
     * @return ($abstract is class-string<T> ? T : object)
     */
    public function make(string $abstract, array $parameters = []): object
    {
        $hasInstanceCache = isset($this->instances[$abstract]);
        if ($hasInstanceCache && $parameters !== []) {
            throw new ContainerException(
                sprintf('Cannot resolve initialized singleton [%s] with parameters.', $abstract)
            );
        }
        if ($hasInstanceCache) {
            // 設計方針通り: 2回目以降のキャッシュヒット時はフックをスキップして返す
            return $this->instances[$abstract];
        }

        // (beforeResolving):
        // 解決開始前フックを発火する（型指定 -> グローバルの順）。
        // ヒント: $concrete だけでなく $abstract（インターフェース名の場合など）も考慮すると良い。
        $concrete = $this->bindings[$abstract]['concrete'] ?? $abstract;
        foreach ($this->beforeResolvingCallbacks as $type => $callbacks) {
            if ($abstract === $type || is_a($abstract, $type, true) || (is_string($concrete) && is_a($concrete, $type, true))) {
                foreach ($callbacks as $callback) {
                    $callback($abstract, $parameters, $this);
                }
            }
        }
        foreach ($this->globalBeforeResolvingCallbacks as $callback) {
            $callback($abstract, $parameters, $this);
        }

        $instance = $concrete instanceof Closure
            ? $concrete($this, $parameters)
            : $this->build($concrete, $parameters);

        $isShared = $this->bindings[$abstract]['shared'] ?? false;
        if ($isShared) {
            $this->instances[$abstract] = $instance;
        }

        // (resolving / afterResolving / $resolved):
        // 1. $this->resolved[$abstract] = true; を記録する
        // 2. resolving フックを発火する（型指定 -> グローバルの順、インターフェース/継承関係も is_a で判定）
        // 3. afterResolving フックを発火する（型指定 -> グローバルの順、インターフェース/継承関係も is_a で判定）
        $this->resolved[$abstract] = true;

        foreach ($this->resolvingCallbacks as $type => $callbacks) {
            if ($abstract === $type || is_a($instance, $type, true)) {
                foreach ($callbacks as $callback) {
                    $callback($instance, $this);
                }
            }
        }
        foreach ($this->globalResolvingCallbacks as $callback) {
            $callback($instance, $this);
        }

        foreach ($this->afterResolvingCallbacks as $type => $callbacks) {
            if ($abstract === $type || is_a($instance, $type, true)) {
                foreach ($callbacks as $callback) {
                    $callback($instance, $this);
                }
            }
        }
        foreach ($this->globalAfterResolvingCallbacks as $callback) {
            $callback($instance, $this);
        }

        return $instance;
    }

    /**
     * @param callable|array{0: object|class-string, 1: string} $target
     * @param array<string, mixed> $parameters
     */
    public function call(callable|array $target, array $parameters = []): mixed
    {
        if (is_array($target)) {
            $targetObject = is_string($target[0]) ? $this->make($target[0]) : $target[0];
            $reflector = new ReflectionMethod($targetObject, $target[1]);
            $dependencies = $this->resolveParameters($reflector->getParameters(), $parameters);

            return $reflector->invokeArgs($targetObject, $dependencies);
        }

        $closure = $target instanceof Closure ? $target : $target(...);
        $reflector = new ReflectionFunction($closure);
        $dependencies = $this->resolveParameters($reflector->getParameters(), $parameters);

        return $reflector->invokeArgs($dependencies);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function build(string $concrete, array $parameters): object
    {
        if (in_array($concrete, $this->resolvingStack, true)) {
            throw CircularDependencyException::fromStack($this->resolvingStack, $concrete);
        }

        try {
            $this->resolvingStack[] = $concrete;

            if (!class_exists($concrete)) {
                throw new NotInstantiableException(
                    sprintf('Target [%s] is not instantiable.', $concrete)
                );
            }

            $reflector = new ReflectionClass($concrete);
            if (!$reflector->isInstantiable()) {
                throw new NotInstantiableException(
                    sprintf('Target [%s] is not instantiable.', $concrete)
                );
            }

            $constructor = $reflector->getConstructor();
            if ($constructor === null) {
                return $reflector->newInstance();
            }

            $dependencies = $this->resolveParameters($constructor->getParameters(), $parameters);

            return $reflector->newInstanceArgs($dependencies);
        } finally {
            array_pop($this->resolvingStack);
        }
    }

    /**
     * @param list<ReflectionParameter> $reflectionParameters
     * @param array<string, mixed> $parameters
     * @return list<mixed>
     */
    private function resolveParameters(array $reflectionParameters, array $parameters): array
    {
        $dependencies = [];
        foreach ($reflectionParameters as $parameter) {
            $dependencies[] = $this->resolveParameter($parameter, $parameters);
        }

        return $dependencies;
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function resolveParameter(ReflectionParameter $parameter, array $parameters): mixed
    {
        $name = $parameter->getName();
        if (array_key_exists($name, $parameters)) {
            return $parameters[$name];
        }

        $type = $parameter->getType();
        if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
            $typeName = $type->getName();
            try {
                return $this->make($typeName);
            } catch (NotInstantiableException $e) {
                if (!$parameter->isDefaultValueAvailable()) {
                    throw $e;
                }
            }
        }

        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }

        $declaringClass = $parameter->getDeclaringClass()?->getName() ?? 'callable';
        throw new UnresolvableParameterException(
            sprintf('Unresolvable parameter [$%s] in [%s].', $name, $declaringClass)
        );
    }
}
