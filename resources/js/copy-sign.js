/*
 * Preserve the source link when a substantial passage is copied from an article.
 * Short selections are left untouched.
 */

import { toast } from './toast';

const MIN_LENGTH = 120;
const locale = document.documentElement.lang;
const copySource = locale === 'fa' ? 'منبع:' : (locale === 'ar' ? 'المصدر:' : 'Source:');
const copyToast = locale === 'fa'
    ? 'نشانی منبع به متن کپی‌شده افزوده شد.'
    : (locale === 'ar' ? 'تمت إضافة رابط المصدر إلى النص المنسوخ.' : 'The source link was added to the copied text.');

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
        e.clipboardData.setData('text/plain', text + '\n\n' + copySource + ' ' + title + '\n' + url);
        e.clipboardData.setData('text/html', html.innerHTML + '<p>' + escape(copySource) + ' <a href="' + escape(url) + '">' + escape(title) + '</a></p>');

        toast(copyToast);
    });
});
