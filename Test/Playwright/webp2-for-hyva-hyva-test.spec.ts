import {
    test,
    expect,
    configureHyvaWebp2ForHyva,
    gotoPage,
    collectGraphqlRequests,
    expectSmallImageHasUrlWebp,
    queryGraphql,
    PRODUCT_URL,
    RELATED_SMALL_IMAGE_QUERY,
} from '@yireo-webp2-for-hyva/webp2-for-hyva';

/**
 * Hyva variant of webp2-for-hyva-test.spec.ts: Every configure call goes through configureHyvaWebp2ForHyva(),
 * because the configure endpoint falls back to Magento/luma when no theme is given.
 */

test.describe('Webp2ForHyva (Hyva)', function () {
    test.beforeEach(async function ({page}) {
        await configureHyvaWebp2ForHyva(page);
    });

    test('does not break the product page and homepage', async function ({page, pageErrors}) {
        await gotoPage(page, PRODUCT_URL);
        await gotoPage(page, '/');

        expect(pageErrors).toEqual([]);
    });

    test('adds url_webp to browser GraphQL slider queries that select a small image', async function ({page}) {
        const graphqlRequests = collectGraphqlRequests(page);

        await gotoPage(page, PRODUCT_URL);
        await page.waitForLoadState('networkidle');

        const sliderRequests = graphqlRequests.filter(graphqlRequest => /small_image\s*\{/.test(graphqlRequest.query));
        test.skip(sliderRequests.length === 0, 'Hyvä no longer uses the GraphQL slider query');

        for (const sliderRequest of sliderRequests) {
            expect(sliderRequest.query).toContain('url_webp');
            expect(sliderRequest.response?.errors, JSON.stringify(sliderRequest.response?.errors)).toBeUndefined();
        }
    });

    test('resolves url_webp for the small image via GraphQL', async function ({page}) {
        await expectSmallImageHasUrlWebp(page);
    });

    test('resolves url_webp for the small image of related products via GraphQL', async function ({page}) {
        const data = await queryGraphql(page, RELATED_SMALL_IMAGE_QUERY);

        expect(data.errors, JSON.stringify(data.errors)).toBeUndefined();
        expect(data.data.products.items.length, 'Indexed products found').toBeGreaterThan(0);
        for (const item of data.data.products.items) {
            for (const relatedProduct of item.related_products ?? []) {
                expect(relatedProduct.small_image, 'Small image of ' + relatedProduct.sku).toHaveProperty('url_webp');
            }
        }
    });
});
