import { ADMIN_TAG, expect, test } from '@hryvinskyi/magento2-e2e';
import type { Admin, Page, Response } from '@hryvinskyi/magento2-e2e';

// A trace would keep the admin's session cookie.
test.use({ trace: 'off' });

/** The page's own config: the channels it knows and the ones whose activities record changes. */
interface SearchConfig {
    readonly channels: Record<string, unknown>;
    readonly changeChannels: readonly string[];
}

/** Opens the Activity Log search page through the admin menu. */
async function openSearchPage(admin: Admin): Promise<void> {
    await admin.openMenuItem('menu-hryvinskyi-activitylog-activity-grid');
    await admin.settled();
    await expect(admin.page.locator('[data-role="search-results"]')).toBeVisible();
}

/** What the template prints for the search script. */
async function readConfig(page: Page): Promise<SearchConfig> {
    const raw = await page.locator('script[data-role="search-config"]').textContent();
    const config: unknown = JSON.parse(raw ?? '{}');
    if (typeof config !== 'object' || config === null || !('channels' in config) || !('changeChannels' in config)) {
        throw new Error('The page prints no channel list for its script.');
    }
    const { channels, changeChannels } = config;
    if (typeof channels !== 'object' || channels === null || !Array.isArray(changeChannels)) {
        throw new Error('The page prints its channels in a shape this test does not know.');
    }

    return { channels: Object.fromEntries(Object.entries(channels)), changeChannels: changeChannels.map(String) };
}

/** Whether a response is the answer to a search of the page. */
function isSearchAnswer(response: Response): boolean {
    return /\/activity\/search\//.test(response.url()) && response.ok();
}

/** The channels of the activities in the first page of a search answer. */
async function channelsOf(response: Response): Promise<string[]> {
    const body: unknown = await response.json();
    const events = typeof body === 'object' && body !== null && 'events' in body ? body.events : [];

    return (Array.isArray(events) ? events : []).map(event => String((event as { channel?: unknown }).channel));
}

test(
    'a filter that asks for activities without changes switches "Changes only" off and locks it, and removing the filter gives the switch back',
    { tag: ADMIN_TAG },
    async ({ admin }) => {
        const page = admin.page;
        await openSearchPage(admin);

        const config = await readConfig(page);
        const withoutChanges = Object.keys(config.channels).find(code => !config.changeChannels.includes(code));
        test.skip(withoutChanges === undefined, 'Every channel of this store records changes, so no filter asks for activities without them.');

        const changesOnly = page.locator('[data-role="changes-only"]');
        const input = page.locator('[data-role="input"]');
        await expect(changesOnly).toBeVisible();
        const wasChecked = await changesOnly.isChecked();
        if (!wasChecked) {
            await changesOnly.check();
        }

        try {
            await input.fill(`channel: ${withoutChanges}`);
            await input.press('Enter');
            await expect(page.locator('[data-role="chips"]')).toContainText(String(withoutChanges));

            await expect(changesOnly).not.toBeChecked();
            await expect(changesOnly).toBeDisabled();

            // The chip goes the way an admin removes the last one: Backspace on the empty input.
            await input.press('Backspace');
            await expect(page.locator('[data-role="chips"]')).not.toContainText(String(withoutChanges));

            await expect(changesOnly).toBeEnabled();
            await expect(changesOnly).toBeChecked();
        } finally {
            if (await input.inputValue() === '' && (await page.locator('[data-role="chips"]').innerText()).trim() !== '') {
                await input.press('Backspace');
            }
            // Checking the box saved the admin's choice, so the choice they had is saved back.
            if (await changesOnly.isEnabled() && (await changesOnly.isChecked()) !== wasChecked) {
                await changesOnly.setChecked(wasChecked);
            }
        }
    },
);

test(
    'with "Changes only" on, the page says how many activities without changes it hides, and "Show them" switches the filter off',
    { tag: ADMIN_TAG },
    async ({ admin }) => {
        const page = admin.page;
        await openSearchPage(admin);

        const config = await readConfig(page);
        const changesOnly = page.locator('[data-role="changes-only"]');
        await expect(changesOnly).toBeVisible();

        // The note is read in the timeline, whose first page the search answers with its activities.
        const timelineButton = page.locator('[data-role="view"][data-view="timeline"]');
        const viewWasTimeline = (await timelineButton.getAttribute('aria-pressed')) === 'true';
        if (!viewWasTimeline) {
            await timelineButton.click();
        }
        const wasChecked = await changesOnly.isChecked();

        const searchAnswer = (): Promise<Response> => page.waitForResponse(isSearchAnswer);
        const setChangesOnly = async (on: boolean): Promise<Response> => {
            const answer = searchAnswer();
            await changesOnly.setChecked(on);

            return answer;
        };

        try {
            // "Last 30 days", the range whose first page the test reads.
            await page.locator('[data-role="range-toggle"]').click();
            const answer = searchAnswer();
            await page.locator('[data-role="preset"]').filter({ hasText: 'Last 30 days' }).click();
            const apply = page.locator('[data-role="range-apply"]');
            if (await apply.isVisible()) {
                await apply.click();
            }
            await answer;

            // Whether the journal holds activities without changes is read from the page's own answers: the first
            // page with the switch off lists activities of a channel that records none.
            if (!(await changesOnly.isChecked())) {
                await setChangesOnly(true);
            }
            const everything = await channelsOf(await setChangesOnly(false));
            await setChangesOnly(true);
            test.skip(
                !everything.some(channel => !config.changeChannels.includes(channel)),
                'The journal holds no activity without changes in the last 30 days, so there is nothing for the switch to hide.',
            );

            const note = page.locator('[data-role="changes-hidden"]');
            await expect(note).toBeVisible();
            await expect(note).toContainText(/\d/);

            await note.getByRole('button').click();

            await expect(changesOnly).not.toBeChecked();
            await expect(note).toBeHidden();
        } finally {
            if ((await changesOnly.isChecked()) !== wasChecked) {
                await changesOnly.setChecked(wasChecked);
            }
            if (!viewWasTimeline) {
                await page.locator('[data-role="view"][data-view="grid"]').click();
            }
        }
    },
);
