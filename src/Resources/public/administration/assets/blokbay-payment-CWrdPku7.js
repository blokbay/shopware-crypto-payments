(() => {
/* Blokbay crypto payments: "Connect with Blokbay" card of the plugin configuration (component blokbay-connect-panel).
 * The HTML (status panel, button, wallet-only form, help) comes translated from the server (/api/_action/blokbay/connect/panel);
 * here the clicks on #blokbay-start and the wallet-only form go to the administration API with the login token. */

const { Component } = Shopware;

function blokbayHttp() {
    const client = Shopware.Application.getContainer('init').httpClient;
    const headers = () => ({ Authorization: `Bearer ${Shopware.Service('loginService').getToken()}`, 'Content-Type': 'application/json' });
    return {
        get: (url) => client.get(url, { headers: headers() }).then((r) => r.data),
        post: (url, body) => client.post(url, body, { headers: headers() }).then((r) => r.data),
    };
}

function blokbaySession() {
    const store = Shopware.Store && typeof Shopware.Store.get === 'function' ? Shopware.Store.get('session') : null;
    return store || (Shopware.State && typeof Shopware.State.get === 'function' ? Shopware.State.get('session') : {}) || {};
}

Component.register('blokbay-connect-panel', {
    template: `
<div class="blokbay-connect-panel">
    <div v-if="loading" style="padding: 12px 0; color: #52667a">…</div>
    <div v-html="html" @click="onClick" @submit="onSubmit"></div>
</div>`,

    data() {
        return { html: '', loading: true };
    },

    created() {
        this.load();
    },

    methods: {
        lang() {
            return String(blokbaySession().currentLocale || 'en-GB');
        },

        result() {
            const m = /[?&]blokbay_connect=([a-z_]+)/.exec(window.location.hash || '');
            return m ? m[1] : '';
        },

        email() {
            const user = blokbaySession().currentUser;
            return user && user.email ? String(user.email) : '';
        },

        load(result) {
            const q = new URLSearchParams({ lang: this.lang(), email: this.email(), result: result === undefined ? this.result() : result });
            this.loading = true;
            return blokbayHttp().get(`_action/blokbay/connect/panel?${q.toString()}`).then((data) => {
                this.html = data && typeof data.html === 'string' ? data.html : '';
            }).catch(() => {
                this.html = '';
            }).finally(() => {
                this.loading = false;
            });
        },

        onClick(event) {
            const link = event.target && event.target.closest ? event.target.closest('a') : null;
            if (!link || link.getAttribute('href') !== '#blokbay-start') {
                return;
            }
            event.preventDefault();
            blokbayHttp().post('_action/blokbay/connect/start', { lang: this.lang() }).then((data) => {
                if (data && typeof data.url === 'string' && /^https?:\/\//.test(data.url)) {
                    window.location.href = data.url;
                }
            });
        },

        onSubmit(event) {
            const form = event.target;
            if (!form || form.id !== 'blokbay-express-form') {
                return;
            }
            event.preventDefault();
            const wallet = form.querySelector('[name="blokbay_wallet"]');
            const email = form.querySelector('[name="blokbay_email"]');
            blokbayHttp().post('_action/blokbay/connect/express', {
                wallet: wallet ? wallet.value : '',
                email: email ? email.value : '',
                lang: this.lang(),
            }).then((data) => {
                const result = data && typeof data.result === 'string' ? data.result : 'failed';
                if (result === 'activated') {
                    window.location.hash = '#/sw/extension/config/BlokbayPayment?blokbay_connect=activated';
                    window.location.reload();
                    return;
                }
                this.load(result);
            });
        },
    },
});

})();
