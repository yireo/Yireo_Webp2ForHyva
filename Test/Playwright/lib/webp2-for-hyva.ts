import {test as baseTest, expect, Page} from '@playwright/test';

export const HYVA_THEME = 'Hyva/default-csp';

export const PRODUCT_SKU = 'yireo-webp2-for-hyva-product';

export const PRODUCT = {sku: PRODUCT_SKU, name: 'Yireo WebP2 For Hyva Product'};

export const PRODUCT_URL = '/' + PRODUCT_SKU + '.html';

export const defaultConfig = {
    'yireo_webp2/settings/enabled': 1,
    'yireo_nextgenimages/settings/enabled': 1,
    'yireo_nextgenimages/settings/convert_images': 1,
    'yireo_nextgenimages/settings/target_directory': 'same_as_source',
    'dev/static/sign': 0,
};

const token = () => process.env.TEST_TOKEN;

export type ConfigurePayload = {
    config?: Record<string, any>;
    product?: boolean | Record<string, any>;
    [key: string]: any;
};

export async function configureWebp2ForHyva(page: Page, payload: ConfigurePayload = {}) {
    const requestData = {
        product: PRODUCT,
        ...payload,
        config: {...defaultConfig, ...(payload.config ?? {})},
    };

    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {
            config: JSON.stringify(requestData),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    if (data.error) {
        throw new Error('Configure error: ' + data.error);
    }

    const errors = [...(data.result?.theme?.errors ?? []), ...(data.result?.product?.errors ?? [])];
    if (errors.length > 0) {
        throw new Error('Configure errors: ' + errors.join(', '));
    }
}

/**
 * The configure endpoint falls back to Magento/luma whenever `theme` is missing, so every configure call in a
 * Hyva test must go through this function.
 */
export async function configureHyvaWebp2ForHyva(page: Page, payload: ConfigurePayload = {}) {
    try {
        await configureWebp2ForHyva(page, {...payload, theme: HYVA_THEME});
    } catch (error) {
        const message = error instanceof Error ? error.message : String(error);
        baseTest.skip(message.includes(`Theme "${HYVA_THEME}" not found`), `Hyvä theme "${HYVA_THEME}" is not installed`);
        throw error;
    }
}

export async function gotoPage(page: Page, url: string) {
    const response = await page.goto(url);
    expect(response?.status(), 'Status of page ' + url).toBe(200);
}

export type GraphqlRequest = {
    query: string;
    response: any;
};

/**
 * Record all GraphQL POST requests of the browser, together with their JSON response
 */
export function collectGraphqlRequests(page: Page): GraphqlRequest[] {
    const requests: GraphqlRequest[] = [];
    page.on('response', async response => {
        const request = response.request();
        if (request.method() !== 'POST' || !new URL(request.url()).pathname.endsWith('/graphql')) {
            return;
        }

        let query = '';
        try {
            query = String(request.postDataJSON()?.query ?? '');
        } catch (error) {
            query = request.postData() ?? '';
        }

        let body: any = null;
        try {
            body = await response.json();
        } catch (error) {
            body = null;
        }

        requests.push({query, response: body});
    });

    return requests;
}

export async function queryGraphql(page: Page, query: string, variables: Record<string, any> = {}): Promise<any> {
    const response = await page.request.post('/graphql', {
        headers: {'Content-Type': 'application/json'},
        data: {query, variables},
    });
    expect(response.status(), 'Status of GraphQL request').toBe(200);

    return response.json();
}

/**
 * GraphQL product queries are answered from the search index, so these queries use any indexed product instead of
 * the product created by the configure endpoint
 */
export const SMALL_IMAGE_QUERY = `{
    products(filter: {price: {from: "0"}}, pageSize: 5) {
        items { sku small_image { url url_webp } }
    }
}`;

export const RELATED_SMALL_IMAGE_QUERY = `{
    products(filter: {price: {from: "0"}}, pageSize: 5) {
        items { sku related_products { sku small_image { url url_webp } } }
    }
}`;

/**
 * Assert that the GraphQL schema accepts the `url_webp` field that this module adds to slider queries
 */
export async function expectSmallImageHasUrlWebp(page: Page) {
    const data = await queryGraphql(page, SMALL_IMAGE_QUERY);

    expect(data.errors, JSON.stringify(data.errors)).toBeUndefined();
    const items = data.data.products.items;
    expect(items.length, 'Indexed products found').toBeGreaterThan(0);
    for (const item of items) {
        expect(item.small_image, 'Small image of ' + item.sku).toHaveProperty('url_webp');
    }
}

export const test = baseTest.extend<{ pageErrors: string[] }>({
    pageErrors: async ({page}, use) => {
        const pageErrors: string[] = [];
        page.on('pageerror', error => pageErrors.push(error.message));
        await use(pageErrors);
    },
});

export {expect} from '@playwright/test';
