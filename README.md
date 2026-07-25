# CoreMail Studio

CORESERVER V2 上で動作する、メールアカウント管理と Web メール閲覧をまとめた軽量 PHP クライアントです。DirectAdmin API でメールアドレスを作成・変更・削除し、IMAP で受信トレイを表示します。

## 必要環境

- PHP 8.1 以上（cURL、mbstring、IMAP 拡張）
- HTTPS
- CORESERVER V2 / DirectAdmin のログインキー

## セットアップ

```bash
cp config.example.php config.php
chmod 600 config.php
```

`config.php` のドメイン、DirectAdmin URL、ログインキー、IMAP / SMTP ホストを設定し、ドキュメントルートを `public/` に向けます。ブラウザでアクセスすると管理者作成画面が開きます。

DirectAdmin 接続の確認前は `directadmin.enabled` を `false` にすると、サーバー側を変更せず UI とアカウント台帳を確認できます。接続情報とデータファイルは公開ディレクトリの外に保存してください。

## ローカル確認

```bash
php -S 127.0.0.1:8080 -t public
```

> 本番運用前に CORESERVER V2 の管理画面でバックアップを取得し、テスト用メールアカウントで API 接続を確認してください。
