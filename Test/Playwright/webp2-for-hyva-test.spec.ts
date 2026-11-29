import {
    test,
    expect,
    configureWebp2ForHyva,
    gotoPage,
    collectGraphqlRequests,
    expectSmallImageHasUrlWebp,
    PRODUCT_URL,
} from '@yireo-webp2-for-hyva/webp2-for-hyva';

test.describe('Webp2ForHyva (Luma)', function () {
    test.beforeEach(async function ({page}) {
        await configureWebp2ForHyva(page);
    });

    test('does not break the product page', async function ({page, pageErrors}) {
        await gotoPage(page, PRODUCT_URL);

        expect(pageErrors).toEqual([]);
    });

    test('does not add url_webp to any browser GraphQL request', async function ({page}) {
        const graphqlRequests = collectGraphqlRequests(page);

        await gotoPage(page, PRODUCT_URL);
        await page.waitForLoadState('networkidle');

        for (const graphqlRequest of graphqlRequests) {
            expect(graphqlRequest.query).not.toContain('url_webp');
        }
    });

    test('resolves url_webp for the small image via GraphQL', async function ({page}) {
        await expectSmallImageHasUrlWebp(page);
    });
});
