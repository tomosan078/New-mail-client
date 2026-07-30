# Associated domain notice

関連ドメインであることと、所有者が **Pronelt** であることを表示する、依存関係のない静的 HTML ページです。

## 利用方法

`index.html` を任意のドメインのドキュメントルートに配置してください。表示中のホスト名はブラウザから自動取得されるため、ドメインごとの書き換えは不要です。

リンク先を設定するには、`index.html` の `body` 要素にある `data-related-name` をリンク先のドメイン名に、`data-related-url` をそのURLに変更してください。リンクは表示中の関連ドメイン名の直下に `go to リンク先名` として表示されます。

ローカルで確認する場合:

```sh
python3 -m http.server 8000
```

その後、`http://localhost:8000` を開きます。
