# Really Simple Calendar

月型・週型・日型のカレンダーを表示する WordPress プラグインです。イベントと表示範囲は管理画面で設定し、公開側はショートコード `[rsc]` またはウィジェットで出します。ビジュアルエディターを有効にすると、ブロックからも出せます。

- バージョン: `0.6.9`
- 必要環境: WordPress 6.7 以上、PHP 8.2 以上
- ライセンス: GPLv2 or later
- 説明ページ: [https://note.com/sandman_jp/n/nb5f32db7279d](https://note.com/sandman_jp/n/nb5f32db7279d)

> **重要:** 0.6.x は、以前のバージョンとの互換性がありません。イベントの保存方式などを変更しているため、以前のバージョンの設定とイベントは引き継がれません。更新前にバックアップを取り、更新後に設定とイベントを入力し直してください。

## 0.6.9 の主な変更

- 管理画面の Ajax のうち、カスタムラベル欄とイベントの絞り込みは Settings を要求します。本体カレンダーでは本体の Settings を要求します。マルチカレンダーでは Multi Calendar の Settings、カレンダー投稿、およびその投稿の `edit_post` を要求します。
- 本体と Multi Calendar のショートコードプレビューは、`id` が無いときは本体の Edit を要求します。Multi Calendar のショートコードプレビューは、`id` の有無にかかわらず Multi Calendar の Edit も要求します。`id` があるときは、そのカレンダーを表示し、ゴミ箱と auto-draft でないカレンダー投稿、未公開なら `read_post`、および `edit_post` を要求します。無効な `id` は拒否します。本体のプレビューでは、さらに Multi Calendar が有効であることと Multi Calendar の Edit を要求します。
- ショートコードプレビューに失敗したときは、既存の読み込み失敗メッセージを出します。

## 0.6.8 の主な変更

- 期間で絞り込んだあとも、表示された行でカスタムラベルの種類変更と画像ボタンが使えます。
- 絞り込み中に保存しても、一覧に出ていないイベントとそのカスタムラベルの選択は残ります。
- マルチカレンダーで期間で絞り込んだあとも、表示された行でカスタムラベルの種類変更と画像ボタンが使えます。
- マルチカレンダーで絞り込み中に保存しても、一覧に出ていないイベントとそのカスタムラベルの選択は残ります。
- 時間カスタムフィールドは開始と終了を保存し、`開始 ~ 終了` と表示します。
- ペアカスタムフィールドは二つの子を保存し、表示名を `{1つ目} ({2つ目})` にします。2つ目が画像のときは括弧を付けません。子のラベルは ① と ② です。
- 時間カスタムフィールド(ペア内の時間を含む)は、終了時刻が開始時刻より前だと、保存とプレビューでエラーになります。

## 0.6.7 の主な変更

- 繰り返しイベント、または複数日の期間イベントをビジュアルエディターで保存すると、**この予定のみ** か **すべての予定** を選べます。
- 画像カスタムラベルで画像を選ぶと、イベントの表示名に `img` タグを保存します。カスタムラベルが使えなくても画像が出ます。
- ウィジェット画面では、従来の Really Simple Calendar ウィジェットを使います。選ぶと設定が出て、選択を外すとカレンダーが出ます。ウィジェット画面ではビジュアルエディターを使いません。
- イベントの表示名を必須にしました。空のままプレビューや保存をすると、エラーを表示します。

## 0.6.6 の主な変更

- マルチカレンダーを保存すると、その投稿の本文に公開用のカレンダー HTML が入ります。
- マルチカレンダーの保存時に、共通イベント項目が送られなくても非表示にしません。
- プレビューの読み込みで、データを読む前に nonce を確認します。
- Plugin Check の指摘のうち、テキストドメイン、ヘッダー、nonce、入力の無害化、直接の DB 更新を修正しました。

## 0.6.5 の主な変更

- 権限のいちばん上の段の表示名を **設定** にしました。保存値のキーは変わりません。
- カスタムラベルの種類名を **プルダウン** にしました。保存値のキーは `select` のままです。
- マルチカレンダーのスタイルシートでは、共通の CSS 欄が **一般設定**、その記事だけの CSS 欄が **この記事用** です。
- ロック、非表示、または削除されたイベントは、ビジュアルエディターで表示名を変えられません。
- ソースコードの見直しとリファクタリング
- その他の不具合の修正

## できること

- 管理画面でイベントを登録し、カレンダー上に表示名を出す
- 月型、週型、日型を切り替える
- 表示の開始位置と期間を指定する
- CSS で見た目を変える
- 表示設定を項目ごとにロックする
- ユーザーロールごとに、表示・編集・設定の権限を付ける
- 拡張機能で、複数カレンダー、表示名の入力種別、ブロックを追加する

プラグインを有効にしただけでは、公開ページは自動では作られません。投稿や固定ページにショートコードを置くか、ウィジェットを追加してください。

## インストール

1. このプラグインのフォルダを `wp-content/plugins/` に置くか、管理画面の **プラグイン > 新規プラグインを追加** からアップロードします。
2. **プラグイン** 画面で Really Simple Calendar を有効化します。
3. 左メニューの **Really Simple Calendar** を開きます。画面タイトルは **Really Simple Calendar - 一般設定** です。
4. まだ一度も保存していないときは **表示設定** が開きます。保存後は **イベント設定** が開きます。

設定画面の URL は `wp-admin/admin.php?page=rsc-general-settings` です。

## テスト

PHPUnit と WordPress のテスト用読み込みで、イベント保存を確認します。

```
composer install
bin/install-wp-tests.sh wordpress_test root '' 127.0.0.1 latest
WP_TESTS_DIR=/tmp/wordpress-tests-lib vendor/bin/phpunit
```

最初の対象は、`event_fields` の正規化、`event_writer` の作成・更新・prune・欠けキー、`SaveEvents::validate_labels()` です。

## 権限

管理者は常にすべての操作ができます。ほかのロールは、管理者が **機能・権限設定** で決めます。画面に出る選択肢は次のとおりです。**全て** は画面に出ません。

| 権限 | できること |
| --- | --- |
| 表示 | 設定画面を開き、プレビューを見る |
| 編集 | 表示に加えて、ショートコード欄を使う |
| 設定 | 編集に加えて、設定を保存する |

初期値は次のとおりです。

| 対象 | 編集者 | 投稿者 | 寄稿者 | 購読者 |
| --- | --- | --- | --- | --- |
| Really Simple Calendar | 設定 | 編集 | 表示 | 表示 |
| マルチカレンダー | 設定 | 編集 | 表示 | 表示 |
| カスタムラベル | 設定 | 設定 | なし | なし |
| ビジュアルエディター | 設定 | 編集 | 編集 | なし |

ロックの操作は管理者だけができます。複数のロールを持つユーザーは、その中でいちばん強い権限になります。

## 管理画面の設定手順

設定を変えたあとは保存してください。保存に成功すると **保存されました。** と表示されます。**プレビューの更新** は画面上のプレビューだけを差し替えます。公開側の表示は、保存するまで変わりません。

権限が **表示** だけのユーザーには、設定フォームは出ません。プレビューは見られます。ショートコード欄は **編集** 以上で出ます。

### イベント設定

イベントを1行ずつ登録します。

- **表示名**: ページに出る名前です。必須です。
- **クラス**: CSS クラス名です。空のときは、文字色と背景色を使います。
- **日付**: 通常のイベント設定では、この日付だけを指定します。

**機能・権限設定** で **高度なイベント設定** をオンにすると、次も出ます。

- **期間**: 開始日と終了日
- **文字** と **背景**: クラスが空のときに使う色
- **繰り返し**: 曜日
- **除外**: 表示しない日付

各行では、カレンダーへの表示・非表示、コピー、削除ができます。一覧の下の **イベントの追加** で行を増やします。管理者は行ごとに **ロックする。** をオンにできます。ロックしたイベントは、ロックした本人でもビジュアルエディターから表示名を変えられません。カレンダーに出さないイベントも、ビジュアルエディターから表示名を変えられません。

一覧の上では、**期間** の開始日と終了日、**並び順**（保存順、昇順、降順）を指定し、**絞り込み** で表示する行を切り替えます。初期の開始日は当月1日です。

保存後、表示を非表示にしたイベントはカレンダーに出ません。繰り返しがなく、日付が空のイベントもカレンダーに出ません。非表示のイベントは、ビジュアルエディターでも表示名を変えられません。

### 表示設定

| 項目 | 選択肢 | 保存後の動き |
| --- | --- | --- |
| カレンダータイプ | 月型、週型、日型 | 公開カレンダーの表の種類が変わります。未設定時は月型です。 |
| 開始 | 以前、現、翌、当日、日付 | 表示の起点が変わります。**以前** の初期の選択肢は 1、2、3 です。未設定時は **現** です。 |
| 表示期間 | 期間、日付 | **期間** は 0 以上の数です。未設定のときは 2 として計算します。上限は月 24、週 52、日 366 です。 |
| 週の始まり | 当日、日曜日から土曜日 | 月型と週型で使います。未設定や範囲外は日曜日です。**当日** はその日の曜日から始まります。 |
| カレンダーの向き | 横型、縦型 | 日型のときだけ画面に出ます。 |
| 共通イベントを表示 | 表示、非表示 | 未設定は表示です。本体の `[rsc]` は、この値に関係なく共通イベントを出します。効くのはマルチカレンダーです。保存時にこの項目が無いときは、今の値を変えません。 |

**ロックする。** をオンにした項目は、ほかのユーザーが変更できません。ショートコードとウィジェットも、ロック中の項目は上書きできません。イベントをロックすると、ビジュアルエディターでも表示名を変えられません。ロックした本人も同じです。

### スタイルシート

**クラススタイル** に CSS を書きます。まだ保存していないときは、`.holiday`、`.important`、`.birthday` の初期 CSS が入ります。保存した CSS は、カレンダー表示時に読み込まれます。

マルチカレンダーの編集画面では、この欄が2つあります。上は **一般設定** で、一般設定の CSS を読み取り専用で出します。下は **この記事用** で、そのカレンダーだけの CSS を書きます。公開表示では、一般設定の CSS のあとに **この記事用** の CSS が続きます。

### カスタムラベル

**カスタムラベル** を有効にし、その拡張の **設定** 権限があるときだけタブが出ます。

各行で次を設定します。

- **名前**: イベント設定の選択肢に出る名前
- **タイプ**: テキスト、テキストエリア、ラジオボタン、プルダウン、Email Field、Image File、時間、ペアフィールド。時間は開始と終了を入れ、`開始 ~ 終了` と表示します。ペアフィールドは二つの子フィールドを別々に設定し、表示名は `{1つ目} ({2つ目})` です。2つ目が画像のときは括弧を付けません。子にペアも置けます。入れ子は3段までです。
- **選択肢**: ラジオボタンとプルダウンで使います。1行に1つ、`値` または `ラベル : 値` の形式です。

表示を非表示にしたラベルは、新しく選ぶ一覧から外れます。すでにそのラベルを使っているイベントでは、選択肢に残ります。

### 機能・権限設定

管理者だけが開けます。プレビューはありません。

**拡張機能**

- **高度なイベント設定**: オンにすると、イベント設定に期間、色、繰り返し、除外が出ます。
- **マルチカレンダー**
- **カスタムラベル**
- **ビジュアルエディター**

チェックを入れて保存すると、その拡張が読み込まれます。権限表では、有効な拡張の行だけが表示されます。無効にした拡張の、保存済み権限は残ります。

**権限管理** では、管理者以外のロールごとに権限を選びます。カスタムラベルとビジュアルエディターでは、**なし** も選べます。カスタムラベルの権限は、同じロールの Really Simple Calendar の権限を超えません。

### コンタクト

連絡先と PayPal の案内です。保存ボタンはありません。

## 公開側への出し方

### ショートコード

基本形は `[rsc]` です。設定画面のショートコード欄で属性を足せます。ロックされていない項目だけ上書きできます。

例:

```
[rsc type="month" from="current" period="0" start_of_week="0"]
```

- `type`: `month`、`week`、`day`
- `from`: `previous`、`current`、`next`、`today`、`date`、負の数、または `YYYY-MM-DD`
- `period`: `last`、`date`、0 以上の数、または `YYYY-MM-DD`
- `start_of_week`: `today`、または `0`（日曜）から `6`（土曜）
- `align`: 日型のとき `0`（横型）または `1`（縦型）

マルチカレンダーは `[rsc id="投稿ID"]` です。そのカレンダーの編集画面に、このショートコードが出ます。

### ウィジェット

**外観 > ウィジェット** で **Really Simple Calendar** を追加します。説明文は **とてもシンプルなシングルカレンダー** です。タイトルと、表示設定と同じ種類の項目を指定できます。空欄や **一般設定と同じ** は、一般設定の値を使います。ロック中の項目は変更できません。ウィジェットを選ぶと設定が出て、選択を外すとカレンダーが出ます。ウィジェット画面ではビジュアルエディターは使いません。

### ブロック

**ビジュアルエディター** を有効にすると、投稿と固定ページでブロック **Really Simple Calendar** が使えます。選べるのはカレンダーだけです。`0` は本体カレンダー、それ以外は読めるマルチカレンダーです。ウィジェット画面では、このブロックは追加できません。

ブロックエディタ上でイベントを開くと、表示名を変えられます。これにはビジュアルエディターの編集権限が必要です。共通イベントでは本体の編集権限、カレンダーのイベントではマルチカレンダーの編集権限と、そのカレンダーを編集できることも必要です。イベント設定でロックしたイベントは、ロックした本人でも表示名を変えられません。イベント設定でカレンダーに出さないイベントも、表示名を変えられません。設定画面のプレビューと、公開ページでは編集欄は出ません。繰り返しのイベント、または複数日にわたる期間のイベントでは、保存のときに **この予定のみ** か **すべての予定** を選びます。**この予定のみ** では、その日が元のイベントの除外日になり、同じ内容の単日イベントが新しい表示名で増えます。**すべての予定** では、そのイベントの表示名をまとめて変えます。

## 拡張機能

拡張は `extensions/` にあり、**機能・権限設定** で有効にしたものだけ読み込まれます。

### マルチカレンダー

左メニューに **RS Multi Calendars** が出ます。カレンダーごとにタイトル、表示設定、イベント、追加 CSS を持てます。スタイルシートでは、一般設定の CSS が **一般設定**、そのカレンダーだけの CSS が **この記事用** です。公開ボックスはタイトルの下にあり、操作は下書き保存と公開（公開済みは更新）です。保存すると、そのカレンダー投稿の本文には、公開ショートコードと同じカレンダー HTML が入ります。表示設定とイベントは、これまでどおり投稿メタと子イベントに保存します。

共通イベントは、一般設定のイベントです。各カレンダーの表示設定で、共通イベントの表示・非表示を選べます。一般設定でロックしているときは、その基準値に従います。保存時にこの項目が送られないときは、そのカレンダーの今の値を変えません。

イベント一覧では **一般設定イベントを隠す。** が最初からオンです。これは編集画面の一覧用で、公開表示の切り替えではありません。

### カスタムラベル

イベントの表示名を、テキスト以外の入力にできます。画像はメディアライブラリから選びます。選んだ画像は `<img>` タグとして表示名に保存するため、カスタムラベルの定義がなくなっても、カスタムラベル拡張を止めても、カレンダーには画像が表示されます。以前の添付 ID で保存した画像イベントは、カスタムラベルの選択が残っていれば、次にイベント設定を保存したときに `<img>` タグへ置き換わります。ペアフィールドは二つの子の値を JSON で保存し、表示するときに一つの表示名へ組み立てます。

### ビジュアルエディター

専用の管理タブはありません。ブロックと、ブロックエディタ上の表示名編集だけです。イベント設定でロックしたイベントは、ロックした本人でも表示名を変えられません。イベント設定でカレンダーに出さないイベントも、表示名を変えられません。プルダウンとラジオボタンで選択肢が空のときは、表示名を保存しません。繰り返しのイベントを保存するときは、**この予定のみ** か **すべての予定** を選びます。

## アンインストール

ブラウザのプラグイン画面から削除すると、データを消すか残すかを確認します。プラグイン一覧の Ajax 削除では、データを削除します。WP-CLI など、確認画面を出せない削除では、データを残してファイルだけ削除します。

削除するデータは、このプラグインの投稿、`smjp_rs_calendar` と `smjp_rsc_` で始まるオプション、同じ接頭辞の投稿メタとユーザーメタ、ウィジェット設定です。

## 技術仕様

### 保存先

一般設定とロックは `wp_options` です。イベント項目は `get_option()` でも読めますが、実体は投稿と投稿メタです。マルチカレンダーの表示設定は、そのカレンダー投稿のメタです。保存後のマルチカレンダー投稿の `post_content` は、公開カレンダーの HTML です。

| オプション名 | 内容 |
| --- | --- |
| `smjp_rs_calendar_type` | `month` / `week` / `day` |
| `smjp_rs_calendar_from` | 開始方法 |
| `smjp_rs_calendar_from_date` | 開始日 |
| `smjp_rs_calendar_previous_from` | 以前の開始オフセット |
| `smjp_rs_calendar_period` | `last` / `date` |
| `smjp_rs_calendar_period_last` | 表示する期間の数 |
| `smjp_rs_calendar_period_date` | 表示の終了日 |
| `smjp_rs_calendar_start_of_week` | 週の始まり |
| `smjp_rs_calendar_align` | 日型の向き |
| `smjp_rs_calendar_view_common_events` | 共通イベント。`1` が表示、`0` が非表示。未設定は表示 |
| `smjp_rs_calendar_style` | 共通 CSS |
| `smjp_rs_calendar_event_fields` | `simple` / `advanced` |
| `smjp_rs_calendar_extensions` | 有効な拡張 |
| `smjp_rs_calendar_capability` | ロールごとの権限 |
| `smjp_rs_calendar_type_lock` など | ロック。値 `1` がロック中 |
| `smjp_rs_calendar_custom_label_*` | カスタムラベルの定義 |
| `widget_smjp_rs_calendar` | ウィジェット |

イベント項目のキーは `smjp_rs_calendar_event_number`、`_event_visible`、`_event_label`、`_event_repeat`、`_event_date`、`_event_last`、`_event_exclude`、`_event_class`、`_event_text_color`、`_event_bg_color`、`_event_lock`、`_event_custom_label_selected` です。

| 投稿タイプ | 用途 | 管理画面 |
| --- | --- | --- |
| `smjp_rs_global_event` | 共通イベント | なし |
| `smjp_rs_calendar` | マルチカレンダー | **RS Multi Calendars** |
| `smjp_rs_event` | カレンダーごとのイベント | なし |

マルチカレンダーの追加 CSS は、投稿メタ `smjp_rs_calendar_style_post` です。

### 主なファイル

- `really-simple-calendar.php`: 本体
- `includes/`: 設定、描画、保存
- `templates/`: 月・週・日の表。テーマの `rsc` ディレクトリがあればそちらを優先します
- `extensions/`: 同梱拡張
- `lang/`: 翻訳
- `hook.html`: フック一覧

### 層の役割

- 描画本体は `includes/calendar/` にあります。月・週・日の表は `templates/` です。`Application\RenderCalendar` は、この描画本体を呼びます。
- 保存は `includes/Persistence/` にあります。一般設定は option または投稿メタ、イベントは投稿と投稿メタです。保存の入口は `smjp_rsc_update_option()` です。
- 表示名の検証は `Application\SaveEvents` にあります。

### フック

プラグインが発火するフックです。引数と呼び出し位置の詳細は `hook.html` を見てください。

描画:

- `smjp_rsc_before_get_calendar` / `smjp_rsc_after_get_calendar`
- `smjp_rsc_before_render_calendar` / `smjp_rsc_after_render_calendar`
- `smjp_rsc_get_calendar_view`
- `smjp_rsc_max_period`
- `smjp_rsc_pre_set_style`
- `smjp_rsc_before_render_calendar_tables` / `smjp_rsc_after_render_calendar_tables`
- `smjp_rsc_get_option` / `smjp_rsc_get_option_{$key}`
- `smjp_rsc_get_stylesheet`
- `smjp_rsc_render_event_label` / `smjp_rsc_event_label_title`
- `smjp_rsc_add_event`
- `smjp_rsc_calendar_event_attrs`

セルと見出し:

- `smjp_rsc_pre_get_td_value` / `smjp_rsc_after_get_td_value`
- `smjp_rsc_get_td_value` / `smjp_rsc_get_td_value_{$dw}` / `smjp_rsc_get_td_value_{$time_id}`
- `smjp_rsc_get_month_td_value` / `smjp_rsc_get_week_td_value` / `smjp_rsc_get_day_td_value`
- `smjp_rsc_get_no_td_value` / `smjp_rsc_get_out_of_term_td_value`
- `smjp_rsc_pre_get_month_th_value` / `smjp_rsc_get_month_th_value` / `smjp_rsc_after_get_month_th_value`
- `smjp_rsc_pre_get_th_value` / `smjp_rsc_get_th_value` / `smjp_rsc_get_week_th_value` / `smjp_rsc_after_get_th_value`
- `smjp_rsc_get_out_of_term_th_value`

管理画面:

- `smjp_rsc_is_plugin_screen`
- `smjp_rsc_get_admin_manage_panel` / `smjp_rsc_get_setting_panels` / `smjp_rsc_get_multi_post_panel`
- `smjp_rsc_get_admin_setting`
- `smjp_rsc_before_view_panel` / `smjp_rsc_before_view_settings` / `smjp_rsc_after_view_settings_fields`
- `smjp_rsc_previous_from_choices`
- `smjp_rsc_before_style_text` / `smjp_rsc_before_style_textarea` / `smjp_rsc_after_style_text`
- `smjp_rsc_get_default_shortcode`
- `smjp_rsc_get_panel_lock_fields` / `smjp_rsc_get_panel_fields` / `smjp_rsc_option_fields` / `smjp_rsc_locked_fields`
- `smjp_rsc_is_disabled`
- `smjp_rsc_get_setting_textfields`
- `smjp_rsc_get_user_capability` / `smjp_rsc_capability_section` / `smjp_rsc_get_capability_types`
- `smjp_rsc_before_event_search_actions` / `smjp_rsc_after_event_search_actions` / `smjp_rsc_get_event_search`
- `smjp_rsc_pre_event_column` / `smjp_rsc_pre_event_label` / `smjp_rsc_after_event_label` / `smjp_rsc_event_label_kses` / `smjp_rsc_after_event_column`
- `smjp_rsc_cl_get_field_types`
- `smjp_rsc_pre_custom_label_column` / `smjp_rsc_pre_custom_label_name` / `smjp_rsc_after_custom_label_name` / `smjp_rsc_after_custom_label_column`

`smjp_rsc_get_day_th_value` は登録されていますが、日表示の見出しは `smjp_rsc_get_week_th_value` を呼びます。

### Ajax

ログイン中の管理画面から呼ばれます。

- `smjp_rsc_get_calendar`
- `smjp_rsc_get_calendar_by_shortcode`
- `smjp_rsc_filter_events`
- `smjp_rsc_mc_get_calendar`
- `smjp_rsc_mc_get_calendar_by_shortcode`
- `smjp_rsc_get_custom_label_field`
- `smjp_rsc_ve_get_event_editor`
- `smjp_rsc_ve_save_event_label`
