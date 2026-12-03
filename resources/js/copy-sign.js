/*
 * Copying more than a couple of lines from an article adds a line naming the
 * source, with its link, to what lands on the clipboard — so wherever the text
 * ends up, the way back here travels with it. A short copy (a word, a command)
 * is left alone.
 */

import { toast } from './toast';

const fun = window.bambooFun || {};
const MIN_LENGTH = 120;

function escape(s) {
    return s.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
}

document.querySelectorAll('[data-copy-sign]').forEach((article) => {
    article.addEventListener('copy', (e) => {
        const selection = window.getSelection();
        const text = selection.toString();

        if (text.trim().length < MIN_LENGTH || !e.clipboardData) return;

        const { title, url } = article.dataset;
        const html = document.createElement('div');
        html.appendChild(selection.getRangeAt(0).cloneContents());

        e.preventDefault();
        e.clipboardData.setData('text/plain', `${text}\n\n${fun.copySource} ${title}\n${url}`);
        e.clipboardData.setData('text/html', `${html.innerHTML}<p>${escape(fun.copySource)} <a href="${escape(url)}">${escape(title)}</a></p>`);

        toast(fun.copyToast);
    });
});
