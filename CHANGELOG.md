# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.6.0] - 2026-12-16

### Changed
- "Changes only" is the admin's choice, overridden while a filter of the search asks for activities without changes:
  the switch is then unchecked and disabled, and its label says why. The rule holds however the filter arrived — typed
  in the bar, applied from the Filters panel, opened from a link or an example, or asked for by another part of the
  page — and the admin's choice applies again once the filter is removed. Before, a link or a filter another part of
  the page asked for switched it off for good, and a typed filter left it on.
- The summary line beside the search options calls the matches "activities" rather than "changes" while "Changes
  only" is not in effect.
- The timeline's "no match" state ("No events match in …", "5 matching events are outside the selected range") speaks
  of events rather than changes while "Changes only" is not in effect, as its head line already did. The timeline's
  wording gains `noResultsEventsTitle`, `outsideEventOne` and `outsideEventMany`.

### Added
- The search page says how many activities "Changes only" hides from the search ("2,929 activities without changes
  are hidden", "10,000+" past the bound), with a "Show them" button that switches it off. The count is asked in the
  grid view too, where the page now reads the first page of a search without filters while the switch is on.
- `Api\Search\HiddenActivityCountInterface` (`@api`): the count of what "changes only" hides from the first page of a
  search, `count(SearchRequestInterface, SearchPageInterface)`. It is given the page the search answered for the same
  request, and without filters, over a range that has ended by the server's time, takes the changes in the range from
  that page's exact total instead of counting them a second time; a range that ends later has its changes counted
  again. The search endpoint answers with it in a new field, `hidden` (`{count, atLeast}` or `null`), counted
  only when the request asks with the query parameter `hidden=1`; without it the field is `null`. The browser's
  `search/request` `toQuery()` adds the parameter for a search with `countHidden: true`, the timeline asks for it on
  the first page of each search when mounted with the option `countHidden: true`, and `parsePage()` reads a body
  without the field as `null`. The search page asks; the other pages that call the endpoint do not, and pay for no
  count.
- `Api\Search\RestrictedSearchKeyInterface` (`@api`): a search key offered only to an admin whose role holds an ACL
  resource. `Model\Search\KeyDescription\KeyDescription` implements it through a new last constructor argument,
  `aclResource` (empty by default: offered to every role that may view the journal). The new
  `Model\Search\OfferedKeyDescriptions` reads `Model\Search\KeyDescriptionPool` and leaves out a key whose resource
  the admin lacks; the search bar's key list (`activity/suggest`), with the key's suggested values, and the Filters
  panel read their keys from it, so they do not offer that key. `Model\Search\KeyDescriptionPool` is unchanged: its
  constructor and `all()` list every description, whatever the admin's role.
- `Model\Search\NoChangeKeys` (`@api`, `di.xml` argument `keys`): the search keys whose matches record no changes.
  The journal lists `request`; the search page prints the list as `noChangeKeys` in its script config.
- `Model\Search\Example\ConfiguredExample` (`@api`): an example search declared in `di.xml` (title, filters, range
  preset), for the `examples` of `Model\Search\ExamplePool`.

## [1.5.0] - 2026-12-10

### Changed
- An activity's IP is the visitor's address `Hryvinskyi\ClientAddress\Api\ClientAddressInterface` answers: the value
  of the request header the store names as trusted (**Stores > Configuration > General > Web > Visitor Address**)
  while it holds exactly one address, else the address Magento resolves. Before, it was always the address Magento
  resolves, which takes the first entry of `X-Forwarded-For`, an entry the visitor writes.

### Added
- `OriginInterface::IP_MAX_LENGTH` (45) and `OriginInterface::USER_AGENT_MAX_LENGTH` (512): the longest IP address and
  user agent an origin holds. `Model\Data\Origin` takes them from the interface, so `Origin::IP_MAX_LENGTH` and
  `Origin::USER_AGENT_MAX_LENGTH` keep their values.
- Requires `hryvinskyi/magento2-client-address` ^1.1.

## [1.4.1] - 2026-12-09

### Added
- Composer suggests `hryvinskyi/magento2-admin-action-log`, `hryvinskyi/magento2-api-logger`,
  `hryvinskyi/magento2-mcp-server-activity-log` and `hryvinskyi/magento2-module-email-logger`.

## [1.4.0] - 2026-11-09

### Added
- `Hryvinskyi_ActivityLog/js/search/diff` compares one line against another with `inline()`, whose tokens are runs
  of letters and digits, runs of whitespace and single other characters, so a changed year or a removed `<!--` is all
  that is marked. A letter's combining marks belong to its word. Each removal or addition between unchanged text is
  placed as early as it can go, except a run that can reach the end of the text, which stays at the end; a run moves
  at most `MAX_TOKENS` tokens, so the work grows with the length of the text.
- `Hryvinskyi_ActivityLog/js/search/diff` compares texts line by line with `lines()`. A line is compared on its text
  alone, so a value saved again through a form, which posts its line breaks as `\r\n`, shows only the lines whose
  text changed. At most `MAX_LINES` (1000) lines a side are aligned after the shared start and end are set aside; a
  longer middle is returned as removed, then added.
- `Hryvinskyi_ActivityLog/js/model/split-diff`: two texts side by side for a split diff. Removed lines are paired
  with added ones, the changed words of a pair are marked when what they share holds at least 30 % of the longer
  line's characters other than whitespace, and unchanged stretches are folded with three rows of context around every
  change.
- `Hryvinskyi_ActivityLog/js/view/split-diff` draws that model as a side-by-side split diff table: numbered lines on
  each side, removed lines light red and added ones light green, changed words in a darker `<del>`/`<ins>`, and a
  button per fold that opens it in place. `expand(button)` opens the fold a host's click landed on.
- The layout handle `hryvinskyi_activitylog_split_diff_assets` adds the table's stylesheet, `css/split-diff.css`, to a
  page that draws it. Its cell rules hold against a host page's table rules up to specificity 0,3,2.
- The README lists the module's published browser modules.

### Changed
- The timeline draws a long value as a split diff in place of a word diff clipped to three lines: the whole value,
  numbered line by line, with unchanged stretches folded. The "Show full diff" toggle is gone; the line under the value
  still gives the lengths and the number of edits.
- The edit count of a long value, in the timeline and in the grid, counts the changed stretches of lines its split
  diff shows, in place of the word edits among the first 600 tokens, which missed a change near the end of a long
  value.

### Removed
- The `showFullDiff` and `collapse` wording of `TimelineAssets::config()`, which only the clipped word diff used. The
  wording gains `foldLines` (a fold's label), `noLine` (the name of an empty side) and `longMetaOne` (the line
  under a long value with one edit).

## [1.3.1] - 2026-11-07

### Changed
- Allows hryvinskyi/magento2-base 3.

## [1.3.0] - 2026-11-07

### Added
- A program that calls the store without signing in (a webhook, a feed fetcher) is named by its user agent's first
  product, `acme-webhook-invoker/1.2384`, instead of "anonymous". The actor stays anonymous: the name is what the
  caller says. Browsers keep the plain "anonymous" (`Model\Actor\Resolver\CallingAgentActorResolver`).
- The Activity Log menu declares three groups, each under its heading: **Logs** (code `logs`), **Pages** (`pages`)
  and **Settings** (`settings`). A channel module puts each of its entries into one of them with the item's `group`
  key. A group none of whose entries the admin may see is not shown.

### Changed
- The menu's entries moved into those groups, with sentence-case labels: **Dashboard** and **All activity** (was
  "All Activity") are under Logs, **Activity log** (was "Configuration") is under Settings. The entries' item names
  are unchanged, so a layout that moves or removes an entry by name keeps working.
- Requires `hryvinskyi/magento2-base` ^2.3, the version whose admin menu has groups.

## [1.2.0] - 2026-10-23

### Added
- `Api\ActorScopeInterface::actAs()`: work done on someone's behalf (a queue consumer carrying out an admin's mass
  action) records its activities for that actor instead of the process. Scopes nest; each ends with its work.
- `Api\UserActorsInterface::actorOf()`: the actor of a Magento account given by user type and id, named as the
  session would name it. The user context resolver now goes through it.
- An operation of a bulk action (an asynchronous web API call, a mass action the admin panel queues) is carried out
  for the admin or integration that scheduled the bulk, not for `cli`.
- `Ui\Component\AclMassAction` is `@api` and takes `aclResources`, a list of resources an admin must hold every
  one of, beside `aclResource`.

### Fixed
- A secret field list changed within one process (a setup patch that merges names into it and reloads the
  configuration) is followed at once; the sanitizer kept the list it read first for the life of the process.
- `i18n/en_US.csv` holds every phrase the module shows (107 were missing).
- The data contracts' docblocks no longer give examples from other modules.

## [1.1.1] - 2026-10-22

### Fixed
- In production mode every activity of a process nobody logged in to was recorded with the actor `cli`:
  a payment provider's webhook, a guest's action, an anonymous REST call. The server API was a constructor
  default, and `setup:di:compile` keeps defaults in the compiled configuration as the command line that
  compiled it saw them. It is now read when an actor is resolved, so such activities are `anonymous` again.
  Activities already recorded keep their actor.

## [1.1.0] - 2026-10-22

### Added
- The search page. **System › Activity Log › All Activity** opens the page "Activity", with a search bar, a time
  range, a Filters panel, "Changes only" and a Timeline or Grid view of the same search.
  - The bar takes filters written as `key: value`. A plain word is a `text` filter. A search holds at most 20
    filters, at most 8 of them `text`, and each value is 1 to 255 characters.
  - The keys of the journal are `by`, `via`, `channel`, `outcome`, `store`, `request` (the correlation id) and
    `text`. `by: "name"`, in double quotes, is that actor exactly. `text` matches each word, at most 8, as a
    substring of the action, the subject, the actor or the correlation id, or of what a module recorded; every word
    must be found, among the newest 10,000 candidates. Past that cap the page shows the partial result and asks you to narrow the
    search.
  - The bar suggests values that occur in the log. The lists are cached for 5 minutes for each admin locale in a new
    cache type, **Activity Log Search** (`hryvinskyi_activity_log_search`). A data patch enables it once.
  - The range is set to the minute, in the store's timezone. The presets are Last hour, Today, Yesterday, Last 7
    days, Last 30 days and Custom. The default is Last 7 days.
  - The Filters panel and the chips stay in sync.
  - "Changes only" is on by default. It is off when a link asks for a request's activities or for a channel that
    records no changes. It is shown only while some installed channel records changes.
  - The choice of Timeline or Grid and "Changes only" are remembered for each admin.
- The timeline: day groups; one sentence for each change, with a "via <channel> <client>" part; values before and
  after, word diffs of long text, added and removed items of JSON lists, and masked values; "N more in this
  request" and the request chip; "Load 50 more" with paging by time and id; and states for an empty log (with example
  searches), for no result (with ways to widen the search) and for a search to narrow.
- The grid columns Field, Before → After and Scope.
- The grid count reads "10,000+" past 10,000 matches. "Select All" is hidden while it does. The CSV export is
  never capped. Mass delete applies to the activities of the search.
- Links: `?<key>=<value>` for any key, and `range=<preset>` or `range=<fromMs>-<toMs>`. The older `?channel=`,
  `?correlation_id=` and `?actor_name=` still work.
- Extension points, all `@api`: search conditions (`Api\Search\SearchConditionInterface`), key descriptions
  (`SearchKeyDescriptionInterface`), suggestion providers (`SuggestionProviderInterface`), examples
  (`SearchExampleInterface`), detail providers (`EventDetailProviderInterface`), change channels
  (`Model\Search\ChangeChannels`), recent subjects (`RecentSubjectsInterface`), subject lookup
  (`SubjectLookupInterface`), activity actors (`ActivityActorsInterface`) and the search itself
  (`ActivitySearchInterface`), with the data types in `Api\Data\Search`. The timeline can be shown on another page
  with the RequireJS module `Hryvinskyi_ActivityLog/js/timeline/timeline` and the layout handle
  `hryvinskyi_activitylog_timeline_assets`.
- On a journal of 1,000,000 rows, every search shape stays under 300 ms (MariaDB 10.6).
- Fields set automatically: `FieldChangeInterface::isAutomatic()` / `withAutomatic()` and
  `EventDetailInterface::getAutomaticCount()` / `withAutomaticCount()` let a detail provider say that the system set a
  changed field by itself while carrying out what the actor asked. The timeline tags such a field "set automatically",
  counts only the fields the actor asked for, and reads a change made only of such fields as "Magento updated …" with
  the actor below; the grid's change columns prefer the fields asked for. The search JSON carries `automatic` on each
  field and `automaticCount` on each detail.

### Changed
- The grid's per-column filters and keyword box are removed; the search bar replaces them. A data patch clears the
  old filters from every saved view once. Each admin's columns, sorting and page size are kept.
- The grid's total is counted up to 10,000 instead of counting every match.

### Fixed
- In the timeline, a before → after value that wraps onto its own line no longer covers the line under it.
- The focus is never lost: picking a calendar day keeps it in the range popover (Esc still closes it), Apply in the
  Filters panel returns it to the Filters button, and Retry or a way out of an empty result moves it to the results.
- Applying the Filters panel replaces only the filters of the controls you changed; two filters of one key stay.
- The grid shows only the latest search: an answer to an earlier one is dropped, every grid request has the page's
  deadline, and a new search clears the selection, so rows chosen for another search never narrow an export.
  "Select All" follows the "10,000+" count as it changes.
- "Widen to last 30 days" is offered only when the range is shorter and the latest match outside it falls inside the
  last 30 days. A list of unchanged fields says when it shows only some of them ("Showing 17 of 60.", with a link to
  the details), and the list of a request's other activities says when it stops at 200.
- Two quick changes of the view or of "Changes only" are saved one after the other, so the last one is kept.
- An activity whose module kept only the number of unchanged fields shows that number, without a link to rows that do
  not exist and without calling it a snapshot. A detail provider says which it is with the second argument of
  `EventDetailInterface::withUnchangedCount()`.
- The hints of the `by` and `store` keys name their exact forms: `by: "name"` for exactly that person, `store: a | b`
  for any of them.
- Admin links are built from the route id, so they work with **Add Secret Key to URLs** on. In 1.0.0, with that
  setting on, the menu entries ("Dashboard", "All Activity", "Admin Requests", "Entity Changes") and the grid's View
  action carried a key that the admin did not accept, and they redirected to the admin start page.

## [1.0.0] - 2026-10-21

### Added
- The journal: an activity has an actor (admin, integration, customer, guest, CLI, cron), a channel, an action, a
  subject, an outcome (`success`, `failure`, `denied`), a duration, a store, an IP address, a user agent and a
  correlation id shared by everything one operation caused.
- Masking of secrets before storage, in arrays and in JSON, XML, form-encoded and plain-text bodies.
- **System › Activity Log**: a dashboard with summary cards and widgets, a grid with CSV export, and a detail page
  for each activity with the rest of its operation.
- Retention for each channel, and a number of days for activities of channels that no installed module registers.
- The contracts channel modules use: `ActivityBuilderInterface`, `ActivityRecorderInterface`, `ChannelInterface`,
  `SanitizerInterface`, `CorrelationScopeInterface`, `DashboardWidgetInterface` and `IconsInterface`.
