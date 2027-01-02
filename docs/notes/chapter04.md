# 第4章 振り返りノート：Laravel サービスコンテナ実践とアンチパターン検証

## 1. 自作コンテナ（第2〜3章）と `illuminate/container` の比較

Pure PHP でコンテナの内部構造を実装したうえで `Illuminate\Container\Container` を実践したところ、以下の設計・機能差異が明確になった。

- **2段階起動（`register()` / `boot()`）**:
  - `register()` ではバインディング登録のみを行い、`make()` を呼ばないことでプロバイダ間の登録順序依存を防ぐ。
  - 全プロバイダの `register()` 完了後に `boot()` を回すことで、別プロバイダが登録した依存を安全に解決できる。
- **コンテキストバインディング（`when()->needs()->give()`）**:
  - 同一インターフェース（`ChannelLoggerInterface`）に依存する `BatchImportHandler` と `SecurityAuditHandler` のコードを一切変えず、組み立て側だけで実装を切り替えられる。
- **`BoundMethod`（`call()` と `bindMethod()`）の挙動差**:
  - 自作 `MiniContainer::call()` では `[ClassName::class, 'method']` の配列形式でも自動でターゲットを `make()` していたが、Laravel の `BoundMethod::call()` では配列形式の `[0]` が文字列のまま `callMethodBinding()` へ渡される。
  - `ClassName::class . '@method'`（`Class@method` 形式）またはインスタンス配列 `[$container->make(...), 'method']` で呼ぶと `callClass()` 経由でインスタンス化される。
- **ライフサイクルフック vs メソッドインジェクション**:
  - `resolving()` コールバックはリフレクションによるメソッドインジェクションではなく、コンテナが `$callback($instance, $this)` を固定引数で呼び出すイベントリスナー的な仕組み。

---

## 2. レガシーコードへの段階的 DI 導入（Seam とメソッドインジェクション）

多くの箇所で `new LegacyInvoiceProcessor()` が直接呼ばれておりコンストラクタを変えられない場合でも、以下の 2 つの接合部（Seam）で既存互換を 100% 保ったままテスト可能化できる。

1. **オプショナル引数（`= null`）によるメソッドインジェクション**:
   - `process(string $invoiceId, int $amount, ?AuditRecorderInterface $recorder = null)` のように末尾へ追加。
   - 既存呼び出し（2引数）は従来の `StaticAuditFacade` へフォールバックし、単体テストや `Container::call()` からはコンテナ登録済み実装を自動注入できる。
2. **Extract and Override（`protected` メソッド抽出）**:
   - `new DateTimeImmutable()` や静的呼び出しを `protected function currentDate()` に切り出し、テスト用無名サブクラスでオーバーライドする。
   - `final` クラスには使えず継承に依存するため、テスト網を張るための過渡期手段として使い、段階的に DI へ移行するのが安全。

---

## 3. アンチパターンの再現と対策

### (1) 長時間プロセス（ワーカー / Octane）での `singleton` 状態汚染
- **現象**: テナント ID やイベント履歴などの可変状態を持つ `RequestContext` を `singleton` にすると、ワーカーの 2 回目以降のジョブでもエラーにならず、**前のジョブ（別テナント）のデータが残留・漏洩するサイレントバグ**が起きる。
- **対策**:
  - `scoped(RequestContext::class)` で登録し、ジョブ／リクエストの境界で必ず `$container->forgetScopedInstances()` を呼ぶ。これにより、同一ジョブ内ではインスタンスを共有しつつ、次のジョブ開始時にはクリーンなインスタンスが再生成される。
  - 根本的には、サービス自体をステートレスに保ち、リクエスト固有の状態をコンテキストオブジェクトや引数へ分離することが重要。

### (2) `resolving` フック乱用による追跡困難性
- **現象**: `resolving()` フックで業務ロジック（割引率の書き換え等）を注入すると、呼び出し側やコンストラクタからは振る舞いが一切見えなくなり、デバッグやテストが困難になる。
- **対策**:
  - 業務上の振る舞い拡張には、同じインターフェースを実装して内側をラップする **明示的な Decorator パターン**（`DiscountingPriceCalculator`）を採用する。
  - 元のクラスを純粋で不変な基本計算に保ち、コンテナのバインディング定義を見れば構成が一目で追える状態を維持する。

---

## 4. 実務での DI コンテナ運用ガイドライン（全4章の総括）

1. **コンストラクタインジェクションを第一選択にする**: 必須依存と不変性（`readonly`）を型で保証し、依存の見通しを保つ。
2. **コンテナはコンポジションルートに閉じ込める**: 業務クラス内でコンテナを直接 `make()` しない（サービスロケータ禁止）。
3. **長時間プロセスでは `singleton` に可変状態を持たせない**: リクエスト／ジョブ単位の状態は `scoped()` ＋ `forgetScopedInstances()` または引数受け渡しで隔離する。
4. **フックは横断的関心事のみに限定する**: ロギング・計測・コンテキスト識別など最小限に留め、業務ルールは明示的な Decorator やファクトリで表現する。
5. **レガシー改善は Seam から始める**: 一気に書き換えられない箇所にはオプショナルメソッドインジェクションや Extract & Override でテストの安全網を張ってからリファクタリングを進める。
