# php-di-solid-lab

PHP 8.5 を用いて、**DI（依存性注入）・SOLID原則・DIコンテナ（メソッドインジェクション・ライフサイクルフック含む）・Laravelサービスコンテナ実践**を体系的に学ぶためのハンズオン学習ラボです。

## 技術スタックと構成方針

- **PHP 8.5 CLI + Composer のみの最小構成**: WebサーバーやDBコンテナは立てず、`php:8.5-cli-alpine` をベースにした軽量コンテナ（Apple Silicon / OrbStack 想定）で実行します。
- **厳格な品質チェック**:
  - すべての PHP ファイルで `declare(strict_types=1);` を必須化（`composer strict` で自動検証）
  - 静的解析: PHPStan Level 9（`composer stan`）
  - 単体テスト: PHPUnit（`composer test`）
- **Pure PHP → Laravel への段階構成**:
  - 第1章〜第3章: フレームワーク非依存の Pure PHP で実装（`Illuminate\*` への依存禁止）
  - 第4章: `illuminate/container` を導入し、自作コンテナとの比較・実践・アンチパターン検証を実施

## ディレクトリ構成

```text
.
├── Dockerfile
├── compose.yaml
├── composer.json
├── phpstan.neon
├── phpunit.xml
├── bin/
│   └── check-strict-types.php
├── docs/
│   ├── curriculum.md          # 全4章のカリキュラム・到達目標・検証観点
│   └── notes/                 # 章ごとの振り返りノート (chapter01.md 〜 chapter04.md)
├── src/
│   ├── Chapter01/             # 第1章: 密結合コードのリファクタリング (手動DI + SOLID)
│   ├── Chapter02/             # 第2章: ミニDIコンテナ自作 (オートワイヤリング + メソッドインジェクション)
│   ├── Chapter03/             # 第3章: DIコンテナのフック機構実装と検証
│   └── Chapter04/             # 第4章: Laravel サービスコンテナ実践とアンチパターン検証
└── tests/
    ├── Smoke/                 # 初期環境動作確認用テスト
    ├── Chapter01/
    ├── Chapter02/
    ├── Chapter03/
    └── Chapter04/
```

## セットアップとコマンド

コンテナを常駐させず、`docker compose run --rm app ...` で必要なときだけ実行します。

```bash
# イメージのビルド
docker compose build

# 依存パッケージのインストール
docker compose run --rm app composer install

# すべてのチェックを一括実行 (strict_types 検証 + PHPStan + PHPUnit)
docker compose run --rm app composer check

# 個別実行
docker compose run --rm app composer strict
docker compose run --rm app composer stan
docker compose run --rm app composer test

# 特定の章のテストだけ実行
docker compose run --rm app ./vendor/bin/phpunit --testsuite Chapter01
```

## 学習カリキュラム

詳細は [docs/curriculum.md](docs/curriculum.md) を参照してください。

1. **第1章**: 密結合コードのリファクタリング（手動DI ＋ SOLID原則）
2. **第2章**: ミニDIコンテナの自作（オートワイヤリングとメソッドインジェクション）
3. **第3章**: DIコンテナのフック機構の実装と検証
4. **第4章**: Laravel サービスコンテナ実践とアンチパターン検証

## 開発・運用フロー（Git / PR）

学習作業は `main` ブランチへ直接コミットせず、以下のトピックブランチ運用を行います。

1. 章や課題ごとに `main` からトピックブランチを作成する（例: `feat/chapter01-manual-di`）。
   ```bash
   git switch main
   git switch -c feat/chapter01-manual-di
   ```
2. 実装・リファクタリング・テスト・振り返りノート（`docs/notes/chapter0X.md`）を作成する。
3. コミット前に Docker 内で全チェックが通ることを確認する。
   ```bash
   docker compose run --rm app composer check
   ```
4. トピックブランチへコミット・プッシュし、`gh pr create` でプルリクエストを作成する。
   ```bash
   git push -u origin feat/chapter01-manual-di
   gh pr create --fill
   ```
5. プルリクエスト上で差分をセルフレビューし、PHPStan および PHPUnit の通過を確認したうえで `main` へマージする。

## セキュリティ・匿名化ポリシー

本リポジトリ内のコード、コメント、ドキュメント、コミットメッセージには以下を一切含めないこととします。

- 個人名
- 実在の企業名・組織名
- 固有の業務システム名・機密情報・認証情報
- ローカル環境の絶対パス（ホームディレクトリパス等）
