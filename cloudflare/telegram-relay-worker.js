/**
 * Cloudflare Worker relay for Telegram/MAX bots and multiple WordPress sites.
 *
 * Telegram webhook URL:
 * https://relay.example.com
 * MAX webhook URL:
 * https://relay.example.com
 *
 * How routing works:
 * - /start krasnodar_l123_xxx -> forwards only to krasnodar site.
 * - /start l123_xxx -> forwards to main site.
 * - normal messages without /start -> forwards to every configured site.
 *   Only the site where chat_id is already linked to a lead will save it.
 */

const SITE_ROUTES = {
	main: 'https://example.com/wp-json/lead-crm/v1/telegram',
	moskva: 'https://example.com/wp-json/lead-crm/v1/telegram',
	krasnodar: 'https://example.com/wp-json/lead-crm/v1/telegram',
	krasnoyarsk: 'https://example.com/wp-json/lead-crm/v1/telegram',
	ekaterinburg: 'https://example.com/wp-json/lead-crm/v1/telegram',
	yaroslavl: 'https://example.com/wp-json/lead-crm/v1/telegram',
};

const DEFAULT_SITE_KEY = 'main';
const REQUEST_TIMEOUT_MS = 8500;

export default {
	async fetch(request) {
		const url = new URL(request.url);

		if ('GET' === request.method && '/' === url.pathname) {
			return jsonResponse({
				ok: true,
				service: 'dizaininteriera-messenger-relay',
				endpoints: ['/telegram', '/max', '/max-api/*'],
				sites: Object.keys(SITE_ROUTES),
			});
		}

		if (url.pathname.startsWith('/max-api/')) {
			return proxyMaxApi(request, url);
		}

		if ('POST' !== request.method || !['/telegram', '/max'].includes(url.pathname)) {
			return jsonResponse({ ok: false, error: 'not_found' }, 404);
		}

		let update;
		try {
			update = await request.json();
		} catch (error) {
			return jsonResponse({ ok: false, error: 'bad_json' }, 400);
		}

		const channel = '/max' === url.pathname ? 'max' : 'telegram';
		const startPayload = 'max' === channel ? getMaxStartPayload(update) : getStartPayload(update);
		const siteKey = getSiteKeyFromPayload(startPayload);
		const maxSecret = request.headers.get('x-max-bot-api-secret') || '';

		if (siteKey && SITE_ROUTES[siteKey]) {
			const response = await forwardUpdate(getTargetUrl(SITE_ROUTES[siteKey], channel), update, maxSecret);
			return response || jsonResponse({ ok: true, routed: siteKey });
		}

		if (startPayload) {
			const response = await forwardUpdate(getTargetUrl(SITE_ROUTES[DEFAULT_SITE_KEY], channel), update, maxSecret);
			return response || jsonResponse({ ok: true, routed: DEFAULT_SITE_KEY });
		}

		const responses = await Promise.allSettled(
			Object.values(SITE_ROUTES).map((targetUrl) => forwardUpdate(getTargetUrl(targetUrl, channel), update, maxSecret))
		);

		for (const result of responses) {
			if ('fulfilled' === result.status && result.value) {
				return result.value;
			}
		}

		return jsonResponse({ ok: true, routed: 'broadcast' });
	},
};

async function proxyMaxApi(request, url) {
	if (!['GET', 'POST', 'DELETE', 'PATCH'].includes(request.method)) {
		return jsonResponse({ ok: false, error: 'method_not_allowed' }, 405);
	}

	const authorization = request.headers.get('authorization') || '';
	if (!authorization) {
		return jsonResponse({ ok: false, error: 'unauthorized' }, 401);
	}

	const apiPath = url.pathname.slice('/max-api'.length);
	if (!/^\/(subscriptions|messages)(?:\/[^/]+)?$/.test(apiPath)) {
		return jsonResponse({ ok: false, error: 'max_api_path_not_allowed' }, 403);
	}

	// platform-api2.max.ru uses a certificate chain that Cloudflare currently
	// rejects with 526. The compatible MAX API host serves the same endpoints.
	const targetUrl = new URL(`https://platform-api.max.ru${apiPath}`);
	targetUrl.search = url.search;

	const init = {
		method: request.method,
		headers: {
			Authorization: authorization,
			'Content-Type': 'application/json; charset=utf-8',
			'User-Agent': 'design-interera-max-proxy/1.0',
		},
	};

	if (!['GET', 'HEAD'].includes(request.method)) {
		init.body = await request.text();
	}

	try {
		const response = await fetch(targetUrl.toString(), init);
		return new Response(await response.arrayBuffer(), {
			status: response.status,
			headers: {
				'Content-Type': response.headers.get('content-type') || 'application/json; charset=utf-8',
				'Cache-Control': 'no-store',
			},
		});
	} catch (error) {
		return jsonResponse({ ok: false, error: 'max_api_unreachable' }, 502);
	}
}

function getStartPayload(update) {
	const text = update && update.message && 'string' === typeof update.message.text ? update.message.text.trim() : '';
	const match = text.match(/^\/start(?:@\w+)?\s+([A-Za-z0-9_-]+)$/);

	return match ? match[1] : '';
}

function getMaxStartPayload(update) {
	return update && 'bot_started' === update.update_type && 'string' === typeof update.payload
		? update.payload.trim()
		: '';
}

function getTargetUrl(telegramUrl, channel) {
	return 'max' === channel
		? telegramUrl.replace('/telegram-webhook', '/max-webhook')
		: telegramUrl;
}

function getSiteKeyFromPayload(payload) {
	if (!payload) {
		return '';
	}

	const match = payload.match(/^([a-z0-9-]+)_l\d+_[a-z0-9]+$/i);

	return match ? match[1].toLowerCase() : '';
}

async function forwardUpdate(targetUrl, update, maxSecret = '') {
	const controller = new AbortController();
	const timeout = setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS);

	try {
		const headers = {
			'content-type': 'application/json',
			'user-agent': 'design-interera-messenger-relay/2.0',
		};
		if (maxSecret) {
			headers['x-max-bot-api-secret'] = maxSecret;
		}

		const response = await fetch(targetUrl, {
			method: 'POST',
			headers,
			body: JSON.stringify(update),
			signal: controller.signal,
		});

		if (!response.ok) {
			return null;
		}

		const data = await response.json();

		if (data && data.method && data.chat_id && data.text) {
			return jsonResponse(data);
		}
	} catch (error) {
		return null;
	} finally {
		clearTimeout(timeout);
	}

	return null;
}

function jsonResponse(data, status = 200) {
	return new Response(JSON.stringify(data), {
		status,
		headers: {
			'content-type': 'application/json; charset=utf-8',
			'cache-control': 'no-store',
		},
	});
}
