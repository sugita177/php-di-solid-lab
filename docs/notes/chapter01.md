# 第1章 振り返りノート：密結合コードのリファクタリング（手動DI ＋ SOLID原則）

## 1. リファクタリングの全体像

業務ロジック・外部 API 通信・時刻取得・ファイル I/O・通知が単一クラスに密結合していた `Legacy\MonthlySalesReportService` を、変更理由と依存の向きに沿って以下の層へ分離した。

- **Domain** (`OrderStatus`, `Order`, `SalesReport`, `ReportDestination`, `SalesReportCalculator`): 外部 I/O や時刻に依存しない純粋なドメインモデルと計算ロジック
- **Contract** (`OrderProviderInterface`, `ReportFormatterInterface`, `ReportStorageInterface`, `NotifierInterface`, `ClockInterface`): 上位層が依存する抽象境界
- **Application** (`MonthlySalesReportGenerator`, `GeneratedReport`): ユースケースのオーケストレーション
- **Infrastructure** (`HttpApiOrderProvider`, `CsvReportFormatter`, `JsonReportFormatter`, `LocalFileReportStorage`, `WebhookNotifier`, `ErrorLogNotifier`, `SystemClock`): 外部 I/O とフォーマットの具象実装
- **Composition Root** (`MonthlySalesReportFactory`): 環境設定値と具象クラスの依存グラフを手動で組み立てる境界

---

## 2. 主な設計判断とトレードオフ

### (1) 抽象化すべきもの・しないもの
- **`SalesReportCalculator` は具象クラスのままにする**: 仕様が単一で I/O を持たないため、テストダブルに置き換える必要がなく、過剰なインターフェース化（Speculative Generality）を避けた。
- **取得・整形・保存・通知・時計はインターフェース化（DIP / ISP）**: 1つの巨大なゲートウェイインターフェースにまとめず、利用側の関心事ごとに小さな契約へ分離した。

### (2) `enum` にすべき値 vs `string` に留める値
- **`OrderStatus` は Backed Enum**: 業務ロジックが `'completed'` かどうかで直接分岐する閉じた集合であり、型安全性の恩恵が大きい。境界（`HttpApiOrderProvider`）で `OrderStatus::from()` を使うことで想定外のステータスを早期検知できる（運用で無視したい場合は `tryFrom()` へ変更可能）。
- **`category` は `string`**: 集計のグルーピングキーとしてのみ使われており、外部システム側で新カテゴリが追加されるたびにアプリを修正しないよう `string` に留めた（OCP）。

### (3) 値オブジェクト（`ReportDestination`）によるプリミティブ執着の解消
- `ReportStorageInterface::save()` の戻り値が素の `string` だと、`$yearMonth` などの他の文字列と型レベルで区別できない。
- `ReportDestination` 値オブジェクトを導入し契約を置き換えたところ、**`MonthlySalesReportGenerator` 本体を 1 行も修正せずに**型安全性と可読性を高められた。
- 一方、`ReportFormatterInterface::format()` の戻り値は直後に `save()` へ渡すだけのため、クラスを増やさず PHPDoc で意図を補う判断とした。

### (4) フォーマットとストレージの分離、および「偶然の重複」
- `ReportFormatterInterface`（データ形式）と `ReportStorageInterface`（永続化先）を分離したことで、「形式 × 保存先」の組み合わせ爆発を防げた。拡張子 `extension()` もフォーマッター自身が返すことで `Generator` 内の型分岐を排除できた（OCP）。
- `ErrorLogNotifier` と `WebhookNotifier` の通知文面は現時点で似ているが、ログ書式と Webhook ペイロードでは将来の変更理由が異なる（偶然の重複）ため、無理に共通化せず独立して保持した。

---

## 3. DI の 3 形式の比較と使い分け基準

| 注入形式 | 特徴とトレードオフ | 今回の適用箇所・使い分け基準 |
| --- | --- | --- |
| **コンストラクタインジェクション** | 必須依存を明示でき、`readonly` で不変性と完全初期化を保証できる。依存が増えると引数が長くなりやすい。 | **基本の第一選択**。`OrderProvider`, `Storage`, `Notifier`, `Clock`, `Calculator` などの必須コラボレータに適用。 |
| **メソッドインジェクション** | 呼び出しごとに異なる依存を渡せる。呼び出し元がインスタンスを用意する必要がある。 | **実行ごとに切り替わる依存**。`MonthlySalesReportGenerator::generate(..., ReportFormatterInterface $formatter)` に適用。 |
| **プロパティ（セッター）インジェクション** | 任意の依存を後から差し替えられるが、注入忘れによる未初期化・可変状態を生みやすい。 | 必須依存には使わず、原則として採用しない（必要な場合はデフォルト実装や Null Object と併用）。 |

---

## 4. ハマりどころとテストの学び

- **テストダブル（スタブ・スパイ・フェイク）の使い分け**: PHP の匿名クラスを使うと、I/O ゼロで決定的なテストが書ける。保存失敗時に通知スパイが `0` 回であることを検証する異常系テストも容易に記述できた。
- **Fail Fast（コンストラクタでの不変条件ガード）**: `LocalFileReportStorage` や `WebhookNotifier` で空のパス・URL をコンストラクタ時に弾くことで、実行時までバグに気づけないリスクを防げる。
- **PHP 特有の落とし穴**:
  - `readonly` クラスのプロパティ昇格を使うとコンストラクタ本体に入る前に初期化されるため、コンストラクタ内での再代入（例：`rtrim()`）はエラーになる。
  - `file_put_contents()` の戻り値は `int|false`（0 バイト書き込みで `0`）のため、`=== false` で厳密比較する必要がある。
  - 短縮記法（`?:`）は真偽の読み違いによるバグを招きやすいため、素直な `if ($result === false)` の方が安全。

---

## 5. 実務への応用・次章への課題

- 手動 DI（`MonthlySalesReportFactory`）は依存の全体像が明示的に追える一方、クラス数や依存の階層が増えると `new` の配線コードが肥大化する。
- 次章（第2章）では、この手動組み立てを自動化する**ミニ DI コンテナ（オートワイヤリング＋メソッドインジェクション）**を Pure PHP で自作し、コンテナの仕組みを深く理解する。
