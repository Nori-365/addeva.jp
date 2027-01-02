# addeva.jp SITE_SPEC

## 基本
- GitHub: `Nori-365/addeva.jp`
- 正本・本番ブランチ: `main`
- 本番Web配置先: `/var/www/addeva/site/`
- 開発ブランチ: `dev`
- 開発Web配置先: `/var/www/addeva/site-dev/`

## メンテナンス用URL
- DNS・ドメイン管理（Value Domain One）：https://one.value-domain.com/login
- VPS管理（さくらのVPS）：https://secure.sakura.ad.jp/vps/
- GitHub：https://github.com/Nori-365/addeva.jp
- デプロイ確認：https://github.com/Nori-365/addeva.jp/actions
- サイト仕様書：https://github.com/Nori-365/addeva.jp/blob/main/SITE_SPEC.md
- Google Analytics：https://analytics.google.com/
- Google Search Console：https://search.google.com/search-console/
- 本番サイト：https://addeva.jp/
- 開発サイト：https://dev.addeva.jp/（TRACE共通認証）
- 管理用URLは必要に応じて更新し、ユーザーへの提示時は通常のリンク形式またはURL文字列とする。Google系サービスはaddeva.jp用アカウントで利用する。
- 公開リポジトリには認証情報、非公開管理画面のURL、アカウント固有の情報を記載しない。

## 更新方法
- HTML / CSS / JS：GitHub経由
- HTML / CSS / JSの開発は原則として`dev`へ直接Commitし、開発サイトで確認後、ユーザーの承認を得て`main`へ反映する。
- 本番のみの緊急修正を行った場合は`dev`にも同期し、両ブランチの差分を確認する。
- `.github/workflows/deploy_vps.yml` は`main`へのpushで本番へ、`dev`へのpushで開発へrsync配備する。開発先は固定パス `/var/www/addeva/site-dev/` とし、本番用VPS_PATHを使用しない。
- `GITHUB_TOKEN`によるpushではpushトリガーが起動しないため、一時workflowから別Commitさせる方式は使用しない。
- 開発サイトはTRACE共通認証で保護する。認証情報はGitHubに記載しない。開発デプロイ前に未認証のHTTPSアクセスでHTTP 401が返ることを確認する。
- 開発サイトのAPI・認証・データ更新機能は本番から分離されていないため、実データを書き込む試験は行わない。proc-scheduleの開発環境は別管理とする。
- Python API・MCP・TRACEのソース：非公開バックエンドリポジトリ `addeva-ops-api` の `main` で管理する。更新手順は同リポジトリの README.md を参照。
- バックエンドの通常のソース更新：GitHub Actions による VPS 自動配備。認証情報・サーバー設定・DB変更など自動配備対象外の作業は個別対応する。
- SSH操作：PuTTY
- PostgreSQL操作：pgAdmin 4
- WinSCPで可能な操作は、原則としてコマンド操作よりWinSCPを優先

## sitemap.xml 管理ルール
- `/sitemap.xml` は、現在意図している公開URLを確認するための基準として使用する。
- 既存ページのファイル名・ディレクトリ・URLを変更する場合は、意図しないURL変更になっていないか `/sitemap.xml` と照合する。
- 検索対象ページを新規作成、削除、またはURL変更した場合は、同じ作業内で `/sitemap.xml` も更新し、実際のサイト構成と一致させる。

### sitemap.xml 非掲載ページ
以下のページは、検索結果への掲載を目的としないため、意図的に `/sitemap.xml` へ掲載しない。

#### noindex ページ
- `/privacy-policy.html`：プライバシーポリシー
- `/terms.html`：利用規約
- `/contact.html`：問い合わせフォーム
- `/contact_thanks.html`：問い合わせ完了
- `/register.html`：製品登録

#### 認証・ユーザー機能
- `/customer.html`
- `/feedback_board.html`
- `/feedback.html`
- `/user_opinion_manage.html`

#### 管理機能
- `/dev_approval.html`
- `/dev_parts_regist.html`

- 原則として、検索結果への掲載を目的としないフォーム、完了画面、認証後ページ、管理画面は `/sitemap.xml` に掲載しない。

## SEO・AI検索対応ルール
- SEO、検索エンジン、AI検索・AIクローラーに関する仕様や推奨事項は変化するため、特定の手法を恒久的な前提としない。
- sitemap.xml、robots.txt、meta情報、構造化データ等を新規作成・更新する際は、その時点のGoogle等の検索エンジンおよび主要AIサービスの公式情報を確認し、効果が認められているものだけを採用する。
- 廃止・非推奨・効果がなくなった設定は継続せず、必要に応じて、ユーザーに確認、同意を得た上で、削除または置き換える。
- 検索対象の公開ページについては、通常検索だけでなくAI検索からの発見・引用・参照も考慮して、クロール可否、index設定、内部リンク、構造化データ、sitemap.xml等の整合性を確認する。
- 正規URLは `https://addeva.jp/`（wwwなし）に統一し、canonical および og:url は原則として正規URLの絶対URLを使用する。

## リダイレクト運用ルール
- `www.addeva.jp` から正規ホスト `addeva.jp` への301リダイレクトは恒久運用とする。
- ページURLを変更した場合は、旧URLから対応する新URLへ301リダイレクトを設定し、原則として少なくとも1年間は維持する。
- 個別ページの301リダイレクトは恒久的に残す前提とはせず、約1年後を目安に見直す。Google Search Console等で旧URLがほぼ消え、新URLへの移行が確認でき、外部リンク等に問題がない場合は削除してよい。
- 2026-09-14に追加した以下の旧海外出張記事の個別301は、2027年9月頃を見直し目安とする。
  - `/contents/first-overseas-business-trip-items.html` → `/contents/overseas-business-trip-items.html`
  - `/contents/first-overseas-business-trip-entry-requirements.html` → `/contents/overseas-business-trip-entry-requirements.html`

## FAQ管理ルール
- FAQの正本データは `/data/faq/` 配下のJSONファイルとする。
- 現在のFAQ正本は以下の3ファイル。
  - `/data/faq/b2b.json`：法人向けサービス（B2B）のFAQ
  - `/data/faq/urbanflex.json`：UrbanFlexのFAQ
  - `/data/faq/bsc20.json`：BSC-20のFAQ
- FAQは `group_id` でグループを識別し、各 `items[].id` で個別FAQを識別する。
- 商品ページやFAQ総合ページへ掲載する場合は、正本JSONから必要なgroup / itemだけを抽出し、公開HTMLへ静的に書き出す。ブラウザ側で全FAQを取得してhidden表示・動的フィルターする方式は使用しない。
- FAQを更新する場合は正本JSONを先に修正し、その内容から表示用HTMLとFAQPage JSON-LDを同期する。HTML本文やJSON-LDだけを単独で正本として更新しない。
- ページごとのFAQ掲載数や並び順は、そのページの目的に応じて必要なitemだけを選択できる。

## TOP 更新情報の運用
- TOPページ `/index.html` の `#updates` は「UPDATES / 更新情報」として、新規ページ公開・既存ページの主要更新を掲載する。
- TOPには最新5件を通常表示し、枠内スクロールは使用しない。
- 6件目を追加する場合は、最古の1件をTOP表示から外す。履歴そのものを削除する必要はない。
- 更新項目は、年月日と内容を表示し、対象ページへ直接リンクする。
- 読み物ページを新規公開した場合は、原則として `/contents/` の一覧にも追加する。

## 読み物一覧の表示ルール
- `/contents/index.html` の `#column` は、記事数の増加を前提として縦方向のコンパクトな一覧とする。
- 各記事は「左に小さなサムネイル、右にカテゴリ・タイトル・説明」の横並びを基本とし、スマホでも同じ構成を維持する。
- 記事は原則として新しいものから上に表示する。

## 画像・バイナリファイルの更新
- 画像等のバイナリファイルは、原則としてユーザーがGitHubへアップロードする。
- GPTはユーザーによるアップロード完了後、GitHub上のファイルを確認してHTML / CSS等の修正を行う。

## サーバー
- Nginx
- FastAPI
- PostgreSQL

## TRACE（独自アクセス解析）
- 2026-12-09導入。Python/FastAPI・SQLiteの独立サービス。既存業務API・PostgreSQLとは分離し、PHPは使用しない。
- 開発者モード：本番ホストの `/trace-mode/`。本番・Dev・解析画面へのリンクを設置。ON/OFFはブラウザ単位で新規セッションに適用する。
- 解析画面：開発ホストの `/trace/`。開発者アクセスは通常集計・CSVから除外し、画面で一時表示・個別セッションの登録解除が可能。
- ページランキング・ページ別セッション一覧をTRACE解析画面に追加。TOPでは直近30日、日別画面では対象日を初期集計期間とする。PV・セッション数・合計/平均可視時間・入口回数・Amazonクリック数で並び替え可能。ページ名/URL検索、流入元・任意期間の指定に対応。開発者アクセスは除外。日別・ページ別セッション一覧から既存セッション詳細を別タブで表示する。 ページ名はページ名マスターを優先し、未登録の場合は本番公開HTMLのtitleをローカル取得、取得不能時はURLを表示。ページ名直後のセッション一覧ボタンは同一タブ、Linkボタンは本番ページを別タブで開く。ランキング内のURL重複表示と横棒を廃止。
- ページランキングの適用済み条件から「CSVコピー」「CSVダウンロード」で分析データを取得できる。1ファイルを集計条件・ページ一覧/ランキング・セッション情報と時系列イベントの3ブロック（空行区切り）に分ける（CSV形式バージョン3）。適用済みランキング上位の該当ページ順にS行のセッション情報と直続するE行の全履歴を出力し、複数ページに該当するセッションは最上位ページで1回のみ出力する。S/Eの項目名を先頭に各1回のみ記載し、E行は直前のS行に属する。イベント数で途中切れを判定可能とし、ページ番号とセッション番号でURLや流入元情報の繰り返しを削減する。対象期間・流入元・ページ検索に該当するランキング全行、該当ページの閲覧またはAmazon遷移を記録したセッションの保存期間内全履歴（対象期間外の前後を含む）を重複なく出力する。開発者アクセス・通常はテストを除外。IP・生の訪問者/セッション/イベント/ページIDは出力せず、外部AIへの自動送信は行わない。
- ランキング見出しのページ名編集ボタンから既存マスターを編集。登録済み全件と未登録閲覧ページの仮入力を表示し、追加・変更・削除・並び順変更後、一括保存で全件をトランザクション置換する。CSRF・リビジョン・重複・上限200行を検証し、仮入力は保存前にDBに反映しない。 編集画面下部のGPT連携ではページID・URL・現在の名称・HTMLタイトル等のJSONデータのみをコピーし、GPT回答のJSONを貼り付けてページ名変更と新規追加を編集表に反映。貼り付け時に既存行を削除せず、DB反映は一括保存時のみ。外部AI APIへの自動送信なし。 編集画面はURLとページ名の上下2項目でスマートフォンの横スクロールを不要にする。GPT連携は全編集行のJSON初期データのみを入力した1テキストボックスに統合し、コピー・貼り付け・編集表への反映を同一欄で行う。編集画面のCSVダウンロードボタンは非表示（CSVエンドポイントは維持）。 URL・ページ名は同じ高さの1行入力欄で上下配置し、カードの余白をコンパクト化。編集表への反映と一括保存は別操作とする。 GPT欄にクリアボタンを設置し、テキストのみ消去する。一括保存ボタンは編集画面の最上部と編集表直下に集約し、GPT欄末尾には置かない。
- TRACE MODE・開発サイト・解析画面の認証を共通化する。いずれかで認証すれば、同一ブラウザでは再認証不要。署名付き認証Cookieの有効期間は24時間とし、開発者モードのON/OFFとは独立する。
- 本番ホストの `/trace-collect/` で収集し、`/includes/head-common.html` から `/trace-collect/tracking.js` を本番だけで読み込む。Devのアクセスは収集しない。GA4・Meta Pixelは併用。
- PV・UU、流入元、訪問回数、ページ表示時間、行動履歴、商品閲覧、Amazonへの遷移クリックを記録。Amazon遷移はリンク先ASINから商品型番を識別し、セッション一覧に商品別・回数別で表示する。旧記録で型番を確定できないものは推定または型番不明と表示する。問い合わせ送信成功のイベントはサイト側に組み込まない。完了ページは通常のページ閲覧として扱う。
- 日本語専用のTRACE MODE・解析画面・ページ名マスター、期間指定CSV。既存DBのベトナム語列は互換性維持のため保存し、画面入力には使用しない。集計・保存期間は今日を含む30日（UTC+7）、CSVは最大7日間。クエリ文字列やフォーム内容は記録しない。認証・管理ページ等は計測対象外。商品ガイド等の未対応公開ページを追加する場合は計測対象パスを確認する。
- VPS実装：`/opt/addeva-trace/`、DB：`/var/lib/addeva-trace/trace.sqlite`、設定：同ディレクトリの `config.json`（認証情報は公開・共有しない）。`enabled` で収集ON/OFF、設定変更後はサービス再起動。
- systemd：`addeva-trace.service`（自動起動）、待受 `127.0.0.1:8766`。Nginx設定：`/etc/nginx/sites-available/addeva-ops-api.conf`。TRACEのサーバー側コードは非公開バックエンドリポジトリ `addeva-ops-api` の `trace/` で管理する。旧PHP移植案の `trace-v1` ブランチは未使用。
- 改修は非公開バックエンドリポジトリで行い、GitHub Actions の構文チェック・差分配備・サービス稼働確認を利用する。TRACE専用の開発環境は設けない。画面・認証・実計測は必要に応じて別途確認する。ZIP等の一時導入ファイルは完了後に削除する。

## 主な共通ファイル
- `/assets/css/main.css`
- `/includes/head-common.html`：共通ヘッダーのページラベル表示・固定ヘッダー高さの同期・TRACE計測タグも管理する。
- `/includes/header.html`：TOPはH1、その他ページはページラベルを共通のタイトル帯へ表示する。
- `/includes/footer.html`
- `/includes/content-product-promo.js`：`/contents/`配下の全ページ（一覧・記事）に表示する固定商品バナーの正本。画像・文言・リンク・CSS・自動切替・スワイプはこの1ファイルで管理する。`/includes/head-common.html` からコンテンツページだけに読み込み、各記事にコードを重複記述しない。
  - 読み物記事末尾のUrbanFlex紹介欄も同ファイルで管理する。既存の紹介文・ボタンは維持し商品画像を付け、紹介欄がない記事には画像付き紹介欄を末尾に追加する。商品紹介動画の画像があるコンテンツ一覧ページには追加しない。

## Amazonアソシエイト表示
- 共通フッター `/includes/footer.html` にAmazon指定の参加表明文を掲載し、Amazonへのリンクがあるページにだけ表示する（`:has()` 非対応の旧ブラウザは規約表示を優先し表示する）。
- Amazonアソシエイトリンクの購入ボタン直下（スマホ固定購入ボタンを含む）に「Amazonアソシエイトリンク（広告）」を視認可能な文字色と 0.75rem（標準12px相当）のサイズで表示する。ボタンの色・文言・リンク先は変更しない。
- 他社商品のアフィリエイトリンクを読み物記事に追加するときは、該当する商品紹介部分にも広告であることを明示する。

## 商品固有ファイルの管理ルール
- 商品シリーズ専用の共通HTML / JS等は、原則として `/includes/` ではなく各商品ディレクトリ内に置く。
- BSC-20関連は `/product/bsc20/` 内で管理する。
- BSC-20サイズ別ページ（`ss.html` / `yoko.html` / `s.html` / `m.html`）では、`/product/bsc20/bsc20-common.js` がシリーズTOP `/product/bsc20/index.html` の `#bsc20-visuals`（ヒーロー・直下の `#brand`・訴求画像）を取得し、サイズ比較を含む商品セクションの直後へ表示する。共通ヒーローCSSは `/product/bsc20/bsc20-common.css` で管理する。
- BSC-20共通説明の正本は `/product/bsc20/index.html`。共通説明を変更するときは、サイズ別ページへ同じ内容を重複記述しない。