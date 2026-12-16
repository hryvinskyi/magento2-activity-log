# Magento 2 Activity Log

One journal of who did what in the store back office, through which channel and with what outcome. The module ships
the journal, its dashboard, its search page and detail page. Channel modules record into it and extend those pages.

## What it does
- Records an **activity** per action: actor (admin, integration, customer, guest, CLI, cron), channel, action,
  subject, outcome (`success`, `failure`, `denied`), duration, store, IP, user agent and a correlation id shared by
  everything one operation caused.
- The IP is the visitor's address as `hryvinskyi/magento2-client-address` reads it. Behind a proxy, name the header the
  proxy sets in **Stores > Configuration > General > Web > Visitor Address**; else the IP is the address Magento
  resolves, whose first `X-Forwarded-For` entry the visitor can write.
- A web request in which nobody is signed in is anonymous. A program calling that way (a payment provider's webhook, a
  feed fetcher) is named by the first product of its user agent, `acme-webhook-invoker/1.2384`; the name is what the
  caller says, never checked. A browser stays plain "anonymous". The browsers are the `browserPrefixes` argument of
  `Model\Actor\Resolver\CallingAgentActorResolver` in `di.xml`.
- Masks secrets before anything is stored: passwords, tokens, keys, cookies and authorization headers, in arrays and
  in JSON, XML, form-encoded and plain-text bodies.
- Shows the journal in **System › Activity Log**: a dashboard with summary cards and widgets, a search page with a
  timeline and a grid, and a detail page per activity with the rest of its operation.
- Records an operation of a bulk action (an asynchronous web API call, an admin mass action run by the queue) for the
  admin or integration that scheduled the bulk, not for the consumer's `cli` process.
- Deletes old activities by the retention each channel sets, and activities of channels no installed module registers
  after a configurable number of days.

The module records nothing by itself. Channel modules do: for example, a module that records REST API calls.

### The search page
**System › Activity Log › All Activity** opens the page titled "Activity".
- **Search bar.** Type words, or filters written as `key: value`. A plain word is a `text` filter. A search holds at most
  20 filters, at most 8 of them `text` (a key nothing answers counts as `text`), and each value is 1 to 255
  characters. The bar suggests values that occur in the log.
- **Time range.** Last hour, Today, Yesterday, Last 7 days, Last 30 days or Custom. The default is Last 7 days. "Last N
  days" runs from the store's midnight N−1 days ago to now. A custom range is set to the minute, in the store's
  timezone.
- **Filters panel.** It shows the same filters as the chips, and each change in one appears in the other.
- **Changes only.** Keeps the activities of channels that record changes. It is on by default. While a filter asks
  for activities without changes — a `request`, a channel that records no changes, or a key a module lists in
  `Model\Search\NoChangeKeys` — it is off and locked, whether the filter was typed, applied from the Filters panel, or
  came with a link or an example. When that filter is removed, your choice applies again. With no channel that
  records changes installed, the page does not show it.
  Beside it, the page says how many activities in the range it hides ("2,929 activities without changes are
  hidden"), counted among those your filters match and shown as "10,000+" past 10,000. "Show them" turns the switch
  off, as unchecking it does.
- **Timeline or Grid.** Both show the same search. The choice and "Changes only" are remembered for each admin.

Keys of the journal:

| Key | Matches |
|-----|---------|
| `by` | Part of the actor's name, or a kind of actor: admin, integration, customer, cli, cron. A name in double quotes, `by: "admin"`, is that actor exactly; the suggestions offer people this way |
| `via` | The client an actor worked through |
| `channel` | The channel the activity came from |
| `outcome` | `success`, `failure` or `denied` |
| `store` | The store view's code or whole name; part of a name only when nothing has that code or name. Several separated by `\|` match any of them |
| `request` | The correlation id shared by everything one request did |
| `text` | Each word, as a substring, in the action, the subject, the actor or the correlation id, or in what a module recorded. Every word must be found, each in any of those places; the first 8 distinct words count |

Modules that record into the journal add keys of their own, such as a record or a field.

`text` is matched among the newest 10,000 activities that the other filters leave. When more than that match, the page
shows the partial result and asks you to narrow the search. Every other search shape stays under 300 ms on a journal of
1,000,000 rows (measured on MariaDB 10.6).

**Timeline.**
- Activities are grouped by day, with one sentence for each change and a "via <channel> <client>" part when the actor
  worked through a client.
- A change shows its values before and after. Long text shows a split diff (numbered lines side by side, the changed
  words marked, long unchanged stretches folded behind a button that opens them), a JSON list shows what was added
  and removed, and a masked value shows no content.
- A field the system set by itself while carrying out what the actor asked (the module that recorded it says so) is
  tagged "set automatically" and is not counted in the sentence. A change made only of such fields reads "Magento
  updated …", with the actor named on the line below. The grid's change columns show the fields the actor asked for.
- "N more in this request" and the request chip filter by the correlation id.
- "Load 50 more" pages by time and id, so a page never skips or repeats a row.
- An empty log offers example searches. A search with no result offers to widen the range or remove the last filter. A
  search that hit the cap asks you to narrow it.

**Grid.** The grid keeps sorting, paging, the column picker, saved views and CSV export. It adds the columns Field,
Before → After and Scope. Its per-column filters and keyword box are gone: the search bar replaces them, and a data
patch clears the old filters from saved views once.
- The count reads "10,000+" past 10,000 matches. The CSV export is not capped.
- Mass delete applies to the activities of the search. "Select All" is hidden while the count reads "10,000+".

**Links.** `?<key>=<value>` opens the page with that filter, and `range=<preset>` or `range=<fromMs>-<toMs>` sets the
range. `<preset>` is `hour`, `today`, `yesterday`, `7d` or `30d`, and the two times are milliseconds since the epoch.
The older `?channel=`, `?correlation_id=` and `?actor_name=` still work.

## Requirements
- Magento 2.4 with PHP 8.1 or later
- `hryvinskyi/magento2-base` ^2.3
- `hryvinskyi/magento2-client-address` ^1.1
- `hryvinskyi/magento2-configuration-fields` ^1.0.11

## Installation
```bash
composer require hryvinskyi/magento2-activity-log
bin/magento module:enable Hryvinskyi_ActivityLog
bin/magento setup:upgrade
```

## Configuration
**Stores › Configuration › Hryvinskyi › Activity Log**
- **Record Activity**: turns the journal on or off. On by default.
- **Secret Field Names**: field names whose values are masked. Names are compared without case, with `-` and spaces
  read as `_`. `password`, `token`, `secret`, `authorization`, `cookie`, `api_key`, `apikey` and `private_key` are always
  masked, whatever this list says.
- **Keep Activity of Removed Channels (days)**: days to keep activities of channels no installed module registers.

ACL: `Hryvinskyi_ActivityLog::dashboard`, `::view`, `::delete`, and `::config` for the settings.

**System › Cache Management › Activity Log Search** (`hryvinskyi_activity_log_search`) keeps the search bar's
suggestions for 5 minutes, for each admin locale. `setup:upgrade` enables it once; if you disable it afterwards, the
module leaves it disabled.

## For channel modules
A channel module depends on this package's `Api/` contracts only:
- `ActivityBuilderInterface` and `ActivityRecorderInterface` build and record an activity. `record()` returns null when
  the journal is off or the write fails; it never throws into the operation being recorded.
- `ChannelInterface` is registered in `ChannelPool`'s `channels` argument (code, label, colours, retention).
- `SanitizerInterface` masks values (`sanitize()`) and message bodies of any format (`sanitizeBody()`).
- `CorrelationScopeInterface` groups the activities of one operation.
- `ActorScopeInterface::actAs()` runs work on someone's behalf: what it records is theirs, not the process's. A
  module whose queue consumer carries out what an admin asked for wraps the work in it.
- `UserActorsInterface::actorOf()` turns a Magento account (user type and id) into the actor the session would name.
- `DashboardWidgetInterface` adds a widget to the dashboard's `WidgetPool`.
- The detail page adds the layout handle `hryvinskyi_activitylog_activity_view_channel_<code>`; a channel puts its
  panel into the `activity.channel.panel` container.
- `IconsInterface` renders a module's SVG icons inline in admin templates.
- The Activity Log menu (layout handle `hryvinskyi_activitylog_menu`, block `hryvinskyi.activity.log.menu`) takes a
  channel's entries in its `items` argument. Each entry names one of the menu's groups in its `group` key: `logs`
  (what was recorded), `pages` (the module's own admin pages) or `settings` (its configuration section). Labels are
  sentence case, and an entry under Settings does not repeat the word "settings" (**Webhook logging**, not "Webhook
  logging settings").

## Extending the search
A module that records into the journal serves its own keys on the search page with the contracts below. They are
`@api`. All of them are `di.xml` arguments of pool classes, and each pool checks its items when it is built: an item
of the wrong type fails there, not in a search.

| Contract | Registered in | What it does |
|----------|---------------|--------------|
| `Api\Search\SearchConditionInterface` | `conditions` of `Model\Search\ConditionPool` | Serves a key: `activityIds($value)` returns a sub-select of journal ids, or null when the value matches nothing. `isResidual()` says the condition is not indexed, so it is applied among the newest candidates only. A key may have conditions from several modules; an activity matches when it matches any of them. |
| `Api\Search\SearchKeyDescriptionInterface` | `keyDescriptions` of `Model\Search\KeyDescriptionPool` | Presents a key: label, hint, control (`text` or `select`), options, group (`fields`, `records`, `people`, `types`, `other`), sort order, whether the Filters panel has a control for it (`isInPanel()`), a companion text box and option targets for a select, and `matchesFieldNames()` when the value names fields. Declare it as a virtual type of `Model\Search\KeyDescription\KeyDescription`; its argument `aclResource` (an ACL resource, empty by default) offers the key only to an admin whose role holds that resource. The pool's `all()` lists every description whatever the admin's role; the search page reads its keys from `Model\Search\OfferedKeyDescriptions`, which leaves out those the admin may not be offered. |
| `Api\Search\RestrictedSearchKeyInterface` | implemented by a key description | `getAclResource()`: the ACL resource an admin's role must hold to be offered the key, or `''` for every role that may view the journal. A key whose resource the admin lacks is left out of the search bar's key list (`activity/suggest`), with its suggested values, and of the Filters panel. It does not stop a search by the key: a condition that serves personal data checks the permission itself. `Model\Search\KeyDescription\KeyDescription` implements it. |
| `Api\Search\SuggestionProviderInterface` | `suggestionProviders` of `Model\Search\SuggestionPool` | Lists the values of one key that occur in the log, at most 200. One bounded query on indexed columns; the provider never caches, because the pool does. Register it under a unique name. |
| `Api\Search\SearchExampleInterface` | `examples` of `Model\Search\ExamplePool` | An example search for the empty log: a title, filters and a range preset. The journal ships none. |
| `Api\Search\EventDetailProviderInterface` | `detailProviders` of `Model\Search\Detail\DetailProviderPool` | Describes the activities of the channels it supports: the verb, what changed, a link to the subject, the changed fields (each saying whether it was set automatically, with their number in `withAutomaticCount()`), and how many fields kept their value (with whether their rows were recorded, so they can be opened). `detailsFor()` also receives the subject names the journal recorded. The first provider that supports a channel serves it. Without one, an activity is shown from the journal alone. |
| `Model\Search\ChangeChannels` | `changeChannels` | The codes of channels that record changes. "Changes only" keeps these channels. |
| `Model\Search\NoChangeKeys` | `keys` | The search keys whose matches record no changes. While a filter on one of them is in the search, "Changes only" is off and locked; the admin's choice applies again when the filter is removed. The journal lists `request`. The list names keys, not conditions, so it applies to every module that serves a listed key. |
| `Model\Search\Example\ConfiguredExample` | a virtual type, as an item of `examples` of `Model\Search\ExamplePool` | An example search declared in `di.xml`: arguments `title` (`translate="true"`), `chips` (items of `key` and `value`) and `preset` (a range preset, default `30d`). A missing title, a malformed filter, no filter or an unknown range fails when the pool is built. |
| `Api\Search\RecentSubjectsInterface` | injected | The subjects changed in the last 30 days as the journal recorded them, for a suggestion provider. |
| `Api\Search\SubjectLookupInterface` | injected | Subjects the journal recorded under a name, for records that were deleted or renamed. |
| `Api\Search\ActivityActorsInterface` | injected | The actor names of a set of activities, for a panel that narrows them by actor. |
| `Api\Search\ActivitySearchInterface` | injected | Runs a search: `search(SearchRequestInterface)` returns a `SearchPageInterface`. |
| `Api\Search\HiddenActivityCountInterface` | injected | How many activities "changes only" hides from a search: `count(SearchRequestInterface, SearchPageInterface)`, given the page `ActivitySearchInterface::search()` answered for the same request, returns a `SearchCountInterface` — the activities in the range that match the filters and whose channel records no changes, exact without filters and counted up to 10,000 with them (`isAtLeast()` past that) — or null for a page after the first, a request that is not "changes only", or while no channel records changes. Without filters, over a range that has ended by the server's time, it takes the changes in the range from the page's exact total rather than counting them again; a range that ends later has its changes counted again, so that a change recorded after the page was counted is never taken for a hidden activity. The search endpoint `activity/search` answers with it as `hidden` when the request asks with `hidden=1`: `{count, atLeast}` or `null`; without the parameter the field is `null` and nothing is counted. A caller that reads an answer without the field treats it as `null`. |

`Api\Data\Search\*` holds the data types these contracts exchange: `SearchRequestInterface`,
`SearchCriterionInterface`, `SearchPageInterface`, `EventViewInterface`, `EventDetailInterface`,
`FieldChangeInterface`, `SuggestionInterface`, and the enums `Verb`, `ValueKind`, `RangePreset`, `SearchKeyControl` and
`SearchKeyGroup`. Create them through their generated factories.

A condition must follow these rules:
- The sub-select selects one column, the journal id, is not correlated with the outer query, and has no order or limit.
  The search places it as `id IN (…)` and owns the candidate limit.
- Bind every value with `where('… ?', $value)`, escape `LIKE` wildcards with `Magento\Framework\DB\Helper::escapeLikeValue()`,
  and compare varchar id columns with string values so that their index is used.

Example: a module serves the key `invoice` from its own table and describes it.

```xml
<type name="Hryvinskyi\ActivityLog\Model\Search\ConditionPool">
    <arguments>
        <argument name="conditions" xsi:type="array">
            <item name="acme_invoice" xsi:type="object">Acme\Billing\Model\Search\InvoiceCondition</item>
        </argument>
    </arguments>
</type>
<type name="Hryvinskyi\ActivityLog\Model\Search\KeyDescriptionPool">
    <arguments>
        <argument name="keyDescriptions" xsi:type="array">
            <item name="invoice" xsi:type="object">Acme\Billing\Model\Search\InvoiceKey</item>
        </argument>
    </arguments>
</type>
<virtualType name="Acme\Billing\Model\Search\InvoiceKey"
             type="Hryvinskyi\ActivityLog\Model\Search\KeyDescription\KeyDescription">
    <arguments>
        <argument name="key" xsi:type="string">invoice</argument>
        <argument name="label" xsi:type="string" translate="true">Invoice</argument>
        <argument name="hint" xsi:type="string" translate="true">Invoice number</argument>
        <argument name="sortOrder" xsi:type="number">300</argument>
        <argument name="group" xsi:type="string">records</argument>
    </arguments>
</virtualType>
```

```php
class InvoiceCondition implements SearchConditionInterface
{
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    public function getKey(): string
    {
        return 'invoice';
    }

    public function isResidual(): bool
    {
        return false;
    }

    public function activityIds(string $value): ?Select
    {
        $connection = $this->resource->getConnection();

        return $connection->select()
            ->from($this->resource->getTableName('acme_invoice_change'), ['activity_id'])
            ->where('invoice_number = ?', $value);
    }
}
```

**Show the timeline on another page.** Add the layout handle `hryvinskyi_activitylog_timeline_assets` to the page, then
`mount(root, options)` the RequireJS module `Hryvinskyi_ActivityLog/js/timeline/timeline`. The mount returns
`show(search)`, `stop()` and `destroy()`. The options are described at the top of `view/adminhtml/web/js/timeline/timeline.js`.

### Published browser modules
Other modules may build on these RequireJS modules. They are pure (no DOM, no wording) unless said otherwise.

- `Hryvinskyi_ActivityLog/js/search/diff` compares two values:
  - `words(before, after)`: words, runs of whitespace and markup tags, over the first `MAX_TOKENS` (600) tokens of each
    side. Returns `{parts, edits, capped, rest}`.
  - `inline(before, after)`: a finer split for one line against another. A token is a run of letters (with their
    combining marks), digits and underscores (any script), a run of whitespace, or any other single character, so
    `31/1/2026` against `31/1/2027` changes only the year. Each removal or addition between unchanged text is placed as
    early as it can go, except a run that can reach the end of the text, which stays at the end: uncommenting
    `<!--  <li>` removes `<!--  `, not `!--  <`, and `<li>` against `<!-- <li> -->` adds ` -->` at the end. A run
    moves at most `MAX_TOKENS` tokens to get there. Returns `{parts: [{op, text}], edits, capped}`.
  - `lines(before, after)`: line by line. A line ends after `\r\n`, `\n` or `\r`, and is equal to another when its
    text is, whichever line break ends it: a browser posts a text area's line breaks as `\r\n`, so a value saved
    again through a form shows only the lines whose text changed. Whitespace inside a line is content. Returns
    `{lines: [{op, text}], capped}`, the text without its line break; between two unchanged lines the removed lines
    come first, then the added ones.
  - `array(before, after)`: the items one JSON list gained and lost against another.

  `inline()` and `lines()` set aside what both sides start and end with, then compare at most `MAX_TOKENS` tokens or
  `MAX_LINES` (1000) lines a side of the middle. A longer middle comes back as all removed, then all added, with
  `capped: true`.
- `Hryvinskyi_ActivityLog/js/model/split-diff` lays two texts out side by side. `split(before, after)` returns
  `{rows, changes, capped}`:
  - a row `{type: 'line', before, after}` has a side `{number, op, parts: [{text, changed}]}` or `null` (nothing
    beside a line the other side does not have). Between two unchanged lines the k-th removed line sits beside the k-th
    added one;
  - the parts of such a pair are marked `changed` where `inline()` finds them different, when the unchanged parts
    hold at least 30 % of the longer line's non-whitespace characters. A pair that shares less, a line with no
    partner, and every pair past the first `MAX_HIGHLIGHTED_PAIRS` (200) of a value are one unmarked part, to be
    drawn as changed as a whole;
  - every change keeps `CONTEXT` (3) unchanged rows visible on each side; a longer unchanged stretch becomes one
    `{type: 'fold', rows}` when it hides at least two rows. Equal texts are one fold;
  - `changes` counts the runs of changed rows, the number of edits the timeline and the grid give for a long value;
    `capped` says a comparison was cut short.
- `Hryvinskyi_ActivityLog/js/view/split-diff` draws that model as a table. It is a DOM adapter: it builds with the
  document it is given, and every text goes in through `textContent`, so stored markup is shown, never built.
  - `render(doc, model, wording, options)` returns a `<table class="split-diff">` of four columns: the line number
    and the text before, the line number and the text after. `wording` is `{fold, filler}`: `fold` labels a fold, `%1`
    standing for the number of rows it hides ("Show %1 unchanged lines"); `filler` is read out for a side with nothing
    in it ("No line"). Either one missing or not a string throws a `TypeError`. `options.formatNumber` writes the
    fold's count (`String` by default).
  - A changed word is a `<del class="split-diff__word">` on the before side and an `<ins class="split-diff__word">` on
    the after side, in a darker shade. A changed line with no marked word has its whole text in one
    `<del class="split-diff__line">`/`<ins class="split-diff__line">`, so a change is never told by colour alone. A side
    with nothing in it holds its `filler` name as visually hidden text.
  - Rows that are not folded sit in plain `<tbody>`s. Each fold is a `<tbody class="split-diff__fold-group">` of its
    own: first the fold's row with its `<button data-action="fold">`, then the rows it hides, each `hidden`.
  - `expand(button)` opens the fold of a `[data-action="fold"]` button and returns `true`; for any other element, or
    a fold already open, it returns `false`. The fold's rows are shown, the fold's own row is hidden but stays in the
    table (a host that closes on a click outside itself still finds the click inside), and the focus moves to the
    first row shown. The table listens to nothing: the host delegates its clicks to `expand()`.

  A page that draws the table adds the layout handle `hryvinskyi_activitylog_split_diff_assets`, which brings the
  stylesheet; the timeline's handle includes it. Long lines are shown in full and wrap. The table's cell rules are
  at least 0,3,2 specific, so a host page's table rules up to that specificity leave its cells alone.

## Known limits
- A denied activity is described as "tried to change" or "tried to delete" only when its channel's module says so;
  otherwise it is shown with its Denied outcome and a generic sentence.
- A search by `text` is matched among the newest 10,000 candidates.

## License
MIT. See [LICENSE](LICENSE).

The admin icons are from [Lucide](https://lucide.dev) (ISC licence; the licence text ships beside them in
`view/adminhtml/web/images/icons/`).
