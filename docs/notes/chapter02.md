# 第2章 振り返りノート：ミニDIコンテナの自作（オートワイヤリングとメソッドインジェクション）

## 1. 自作 DI コンテナの全体像

Pure PHP のリフレクション API（`ReflectionClass`, `ReflectionMethod`, `ReflectionFunction`, `ReflectionParameter`, `ReflectionNamedType`）のみを用いて、`MiniContainer` と専用例外階層を実装した。

- **バインディング管理**: `bind`（毎回生成）、`singleton`（共有インスタンス）、`instance`（既存オブジェクト登録）、`has`
- **オートワイヤリング (`make`)**: コンストラクタ引数の再帰的解決と `Closure` ファクトリ実行
- **メソッドインジェクション (`call`)**: `Closure`、`callable`、`[$object, 'method']`、`[ClassName::class, 'method']` の統一的な引数解決と実行
- **例外階層**: `ContainerException` を基底とし、`NotInstantiableException` / `UnresolvableParameterException` / `CircularDependencyException` に原因別で分離

---

## 2. 主な設計判断とトレードオフ

### (1) 引数解決の優先順位
`resolveParameter()` における優先順位を以下の順で設計した：
1. **明示的な実行時パラメータ (`$parameters`)**: `isset()` ではなく `array_key_exists()` を使うことで、`'greeting' => null` のように明示的に `null` が指定された場合もコンテナ解決より優先できる。
2. **コンテナによる型ヒント解決 (`ReflectionNamedType` かつ `!$type->isBuiltin()`)**: コンテナにバインディングがあればデフォルト値より優先して注入する。未登録インターフェース等（`NotInstantiableException`）の場合のみ、デフォルト値があればフォールバックする。
3. **デフォルト値 (`isDefaultValueAvailable()`)**: プリミティブ型（例：`int $limit = 10`）や未登録の任意依存を救済する。
4. **解決不可**: どの条件も満たせない場合は `UnresolvableParameterException`（宣言元クラス名・パラメータ名付き）を送出する。

> **学び**: 「デフォルト値」を「コンテナ解決」より先に優先すると、コンテナに登録済みの `?ClockInterface $clock = null` などが常に `null` になってしまうため、必ず「コンテナ解決 → デフォルト値」の順にする必要がある。

### (2) 共有インスタンスキャッシュとパラメータ付き `make()`
- `$instances` は `singleton()` 初回解決分と `instance()` 登録分の「共有インスタンス専用キャッシュ」として分離。
- すでに初期化済みの `singleton` に対してパラメータ付き `make($abstract, ['label' => '...'])` が呼ばれた場合は、古いインスタンスを黙って返すのではなく `ContainerException` を送出して Fail Fast する方針とした。
- 再バインド時（`bind()`）には `unset($this->instances[$abstract])` を行い、古い共有インスタンスが残らないようにした。

### (3) 循環参照検知と `try / finally`
- `$resolvingStack` で解決中のクラス名を追跡し、再帰中に同じクラスが現れたら `CircularDependencyException::fromStack()` で `A -> B -> A` の経路を出力して停止する。
- `try { ... } finally { array_pop($this->resolvingStack); }` により、正常時・例外発生時のどちらでも確実にスタックを巻き戻す。

### (4) メソッドインジェクション（`call()`）と重複排除
- `is_array($target)` は `ReflectionMethod`、それ以外の `callable` / `Closure` は First-class Callable 構文（`$target(...)`）で `Closure` に統一して `ReflectionFunction` で扱う。
- `build()` と `call()` の引数解決ループは `resolveParameters()` に共通化し、重複を排除した。

---

## 3. ハマりどころと PHPStan Level 9 の学び

- **配列代入のミス**: `$this->bindings[] = [$abstract => ...]` としてしまうと数値キーのネスト配列になり、`has()` や型推論が壊れる。
- **PHPStan Level 9 の型絞り込み（Type Narrowing）**:
  - 前の `if` で `throw` して抜けた条件の反対側はすでに確定しているため、冗長な条件式は `alwaysTrue` として検出される。
  - PHPDoc で厳密に `@param callable|array{0: object|class-string, 1: string}` と宣言すると、到達不能な `throw` や冗長な `is_callable()` が `deadCode.unreachable` / `alreadyNarrowedType` になる。
  - `call(): mixed` の戻り値に対しては、テスト側で `assertInstanceOf(GeneratedReport::class, $result)` を挟むことで PHPStan が型を絞り込める。

---

## 4. 手動 DI との比較と次章への課題

- 第1章の `MonthlySalesReportGenerator`（5つの依存を持つサービス）を、第2章の `MiniContainer` ではインターフェース 4 つを登録するだけで `make()` 一発で組み立てられ、`call([$generator, 'generate'], ...)` で実行できた。手動 `new` の配線コードが劇的に減る一方、実行時まで解決エラーが見えにくいというトレードオフがある。
- 次章（第3章）では、このコンテナにライフサイクルフック（`beforeResolving` / `resolving` / `afterResolving` / `rebinding`）を追加し、OCP に基づく横断的関心事の差し込みと副作用のトレードオフを検証する。
