/**
 * mod_qltodo – stability "ajax" (fast and breakable)
 *
 * Only loaded when the module parameter "stability" is "ajax". All buttons and links of the module are
 * plain forms/links that also work without JavaScript ("php" mode); this script takes them over:
 * - open / close the drawer without a request
 * - every other form submit and edit/delete link is sent to com_ajax (QltodoHelper::taskAjax()),
 *   which renders the module with the normal PHP layouts; the drawer content is swapped in.
 * - if a request fails in any way, the form is submitted (or the link followed) the normal way.
 *
 * @copyright  Copyright (C) 2026. All rights reserved.
 * @license    GNU General Public License version 2 or later;
 */

((document, window) => {
    'use strict';

    const PARAM_TASK = 'qltodotask';
    const PARAM_MODULE = 'qltodo_module';
    const PARAM_PAGE = 'qltodo_page';
    const PARAM_ITEMID = 'Itemid';
    const TASK_SIDEBAR_OPEN = 'todo.sidebar.open';
    const TASK_SIDEBAR_CLOSE = 'todo.sidebar.close';
    const ID_SIDEBAR = 'qltodosidebar';
    const ID_OVERLAY = 'qltodooverlay';
    const ID_TOGGLE_BAR = 'qltodoToggleBar';
    const ID_OPEN_BUTTON = 'qltodoOpenSidebarBtn';
    // link parameters taken over into an ajax request (never option, view, … of the linked page)
    const isModuleParam = (key) => key.startsWith('qltodo') || /^[0-9a-f]{32}$/.test(key);

    const initialize = () => {
        const sidebar = document.getElementById(ID_SIDEBAR);
        const overlay = document.getElementById(ID_OVERLAY);
        const toggleBar = document.getElementById(ID_TOGGLE_BAR);

        if (!sidebar || !overlay || !toggleBar || !sidebar.dataset.qltodoAjaxUrl) {
            return;
        }

        const config = {
            url: sidebar.dataset.qltodoAjaxUrl,
            module: sidebar.dataset.qltodoModule || '0',
            itemid: sidebar.dataset.qltodoItemid || '0',
        };
        let busy = false;

        const openSidebar = () => {
            sidebar.classList.add('open');
            overlay.classList.add('show');
            toggleBar.classList.add('hide');
        };

        const closeSidebar = () => {
            sidebar.classList.remove('open');
            overlay.classList.remove('show');
            toggleBar.classList.remove('hide');
            informPanelClosed(config.url);
        };

        const showMessages = (messages) => {
            if (!messages || typeof messages !== 'object') {
                return;
            }
            const texts = Object.values(messages).flat().filter(Boolean);
            if (texts.length) {
                window.alert(texts.join('\n'));
            }
        };

        const request = async (data) => {
            data.set(PARAM_MODULE, config.module);
            data.set(PARAM_ITEMID, config.itemid);
            data.set(PARAM_PAGE, window.location.href.split('#')[0]);

            const response = await fetch(config.url, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: {'Accept': 'application/json'},
            });
            if (!response.ok) {
                throw new Error(`Request failed: ${response.status}`);
            }
            const json = await response.json();
            if (!json || !json.success || typeof json.data !== 'string') {
                throw new Error((json && json.message) || 'Request failed');
            }
            showMessages(json.messages);
            return json.data;
        };

        const applyResponse = (html) => {
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const newSidebar = doc.getElementById(ID_SIDEBAR);
            if (!newSidebar) {
                throw new Error('No drawer in response');
            }
            sidebar.innerHTML = newSidebar.innerHTML;

            const newOpenButton = doc.getElementById(ID_OPEN_BUTTON);
            const openButton = document.getElementById(ID_OPEN_BUTTON);
            if (newOpenButton && openButton) {
                openButton.textContent = newOpenButton.textContent;
            }
            openSidebar();
        };

        const run = async (data, fallback) => {
            if (busy) {
                return;
            }
            busy = true;
            sidebar.classList.add('loading');
            try {
                applyResponse(await request(data));
            } catch (error) {
                fallback();
            } finally {
                busy = false;
                sidebar.classList.remove('loading');
            }
        };

        const getFormData = (form, submitter) => {
            let data;
            try {
                data = new FormData(form, submitter);
            } catch (error) {
                data = new FormData(form);
            }
            // older browsers ignore the submitter argument
            if (submitter && submitter.name && !data.getAll(submitter.name).includes(submitter.value)) {
                data.append(submitter.name, submitter.value);
            }
            return data;
        };

        const getTask = (form, submitter) => {
            if (submitter && submitter.name === PARAM_TASK) {
                return submitter.value;
            }
            const field = form.elements.namedItem(PARAM_TASK);
            return field && 'value' in field ? field.value : '';
        };

        // fallback: normal submit, page reload ("php" behaviour)
        const submitNormally = (form, submitter) => {
            if (submitter && submitter.name) {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = submitter.name;
                hidden.value = submitter.value;
                form.appendChild(hidden);
            }
            form.submit();
        };

        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !(sidebar.contains(form) || toggleBar.contains(form))) {
                return;
            }
            const submitter = event.submitter || null;
            const task = getTask(form, submitter);
            event.preventDefault();

            if (task === TASK_SIDEBAR_OPEN) {
                openSidebar();
                return;
            }
            if (task === TASK_SIDEBAR_CLOSE) {
                closeSidebar();
                return;
            }
            run(getFormData(form, submitter), () => submitNormally(form, submitter));
        });

        // edit / delete links in the list
        sidebar.addEventListener('click', (event) => {
            // e.g. the delete confirmation was cancelled
            if (event.defaultPrevented) {
                return;
            }
            const link = event.target.closest('a[href]');
            if (!link || !sidebar.contains(link)) {
                return;
            }
            let url;
            try {
                url = new URL(link.href, window.location.href);
            } catch (error) {
                return;
            }
            if (!url.searchParams.get(PARAM_TASK)) {
                return;
            }
            event.preventDefault();
            const data = new FormData();
            url.searchParams.forEach((value, key) => {
                if (isModuleParam(key)) {
                    data.append(key, value);
                }
            });
            run(data, () => {
                window.location.href = link.href;
            });
        });

        overlay.addEventListener('click', (event) => {
            event.preventDefault();
            closeSidebar();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && sidebar.classList.contains('open')) {
                closeSidebar();
            }
        });
    };

    // remember in the session that the drawer is closed (it stays closed on the next page)
    const informPanelClosed = async (taskUrl) => {
        try {
            await fetch(taskUrl.replace('method=task', 'method=informPanelClosed'), {
                method: 'GET',
                headers: {'Accept': 'application/json'},
                credentials: 'same-origin',
            });
        } catch (error) {
            // not important, the drawer is closed anyway
        }
    };

    if (document.readyState !== 'loading') {
        initialize();
    } else {
        document.addEventListener('DOMContentLoaded', initialize);
    }

})(document, window);
