from pathlib import Path
import sys
from bs4 import BeautifulSoup
import requests

url = 'http://127.0.0.1:19084'
session = requests.Session()
session.auth = ('admin', Path('.sandbox/admin.private').read_text())
shop = '/admin/plandalf'
slug = 'photography-course-bundle-ZJqYbR5lP36'
host = 'webflow-review-studio.plandalf.dev'


def get(path, client=session):
    result = client.get(url + path, timeout=5)
    assert result.status_code == 200, (path, result.status_code)
    if client is requests and "plandalf-sdk" in result.text:
        policy = result.headers["Content-Security-Policy"]
        for source in (host,"js.stripe.com","*.js.stripe.com","hooks.stripe.com","api.stripe.com","*.paypal.com","*.paypalobjects.com","fonts.googleapis.com","fonts.gstatic.com","countdown.plandalf.dev","*.r2.cloudflarestorage.com","unsafe-inline","data:","https://plandalf.dev"):
            assert source in policy, source
    return BeautifulSoup(result.content.decode("utf8"), 'html5lib')


def submit(path, page, name, changes, error=None):
    form = page.select_one('form[name="%s"]' % name)
    if name == 'Page':
        title = page.select_one('input[name$="[title]"]')
        form = title.find_parent('form')
        path = form['action']
        prefix = title['name'].split('[')[0]
        changes = {prefix+k[4:]:v for k,v in changes.items()}
        if error:
            error = prefix+error[4:]
    data = {}
    for node in form.select('input[name],select[name]'):
        if node.get('type') in ('checkbox', 'radio') and not node.has_attr('checked'):
            continue
        option = node.select_one('option[selected]') or node.select_one('option')
        data[node['name']] = (option or node).get('value', '')
    data.update(changes)
    result = session.post(url + path, data=data, timeout=6, allow_redirects=False)
    print(path, result.status_code, error or 'save', flush=True)
    if not error:
        assert result.status_code in (302, 303)
        return
    doc = BeautifulSoup(result.content.decode("utf8"), 'html5lib')
    assert len(doc.select('.content-header')) == len(doc.select('header')) == len(doc.select('title')) == 1
    assert result.status_code in (200, 422)
    wrong = doc.select('.has-error input,.has-error select')
    messages = doc.select('.has-error li')
    print([i['name'] for i in wrong], [m.text.strip()[:90] for m in messages])
    assert len(wrong) == len(messages) == 1 and wrong[0]['name'] == error
    assert doc.text.count(messages[0].text.strip()) == 1
    assert messages[0] in wrong[0].parent.parent.descendants
    if name == 'Page':
        assert doc.select_one('input[name$="[title]"]')['value'] == 'Retained'


def admin():
    assert requests.get(url + shop, timeout=5).status_code == 401
    import sqlite3
    db = sqlite3.connect(__import__('os').getenv('SCHOOL_DB', '.sandbox/site/var/school.sqlite'))
    db.execute('update page set buy=null, checkout=null, timer=null, title=slug')
    db.commit()
    dashboard = get('/admin')
    assert any(a.get('href','').endswith(shop) and 'Plandalf settings' in a.text for a in dashboard.select('a'))
    settings = get(shop)
    assert 'Without both' in settings.text and 'shop’s own' in settings.text
    refused = session.post(url + shop, data={'form[host]':'bad.plandalf.dev','form[mode]':'live'}, timeout=5)
    assert refused.status_code == 422
    rejected = BeautifulSoup(refused.content.decode('utf8'), 'html5lib')
    assert len(rejected.select('.content-header')) == len(rejected.select('header')) == len(rejected.select('title')) == 1
    assert 'csrf' in rejected.text.lower()
    submit(shop, settings, 'form', {'form[host]':'evil.test'}, 'form[host]')
    submit(shop, settings, 'form', {'form[host]':host, 'form[mode]':'test', 'form[load_on_every_page]':'1'})
    assert get('/plain', requests).select_one('script[async]')
    submit(shop, get(shop), 'form', {'form[load_on_every_page]':None})
    for i, kind in enumerate(('buy','checkout','timer'), 1):
        path = f'/admin/app/page/{i}/edit'
        page = get(path)
        assert 'Without both' in page.text if i < 3 else 'shop’s own' in page.text
        if i == 1:
            assert all(label in page.text for label in ['Centred box','Full screen','Centre','starter style'])
        key = 'Page[%s][%s]' % (kind, 'timer' if i == 3 else 'link')
        submit(path, page, 'Page', {key:'bad link','Page[title]':'Retained'}, key)
        submit(path, page, 'Page', {key:'spring' if i == 3 else f'https://example.test/{slug}/?v=1', **({'Page[buy][label]':'Buy now'} if i == 1 else {})})
        assert ('Buy now', slug, 'spring')[i-1] in get(f'/admin/app/page/{i}/show').text
        other = f'/admin/app/page/{i % 3 + 1}/show'
        assert 'Plandalf' in get(other).text
    assert 'Buy now' in get('/admin/app/page/list').text
    plain = '/admin/app/page/4/edit'
    submit(plain, get(plain), 'Page', {'Page[title]': 'No elements'})
    assert db.execute("select buy,checkout,timer from page where slug='plain'").fetchone() == (None,None,None)
    kept = get(plain)
    assert kept.select_one('input[name$="[title]"]')['value'] == 'No elements'
    assert all(not kept.select_one(f'input[name$="{n[4:]}"]').get('value') for n in ('Page[buy][link]', 'Page[checkout][link]', 'Page[timer][timer]'))
    first = '/admin/app/page/1/edit'
    submit(first, get(first), 'Page', {'Page[buy][link]': '', 'Page[title]':'Updated'})
    assert db.execute("select title,buy from page where slug='buy'").fetchone() == ('Updated', None)
    assert 'data-plandalf-' not in str(get('/buy', requests))
    submit(first, get(first), 'Page', {'Page[buy][link]': slug, 'Page[buy][label]': '', 'Page[title]': 'Retained'}, 'Page[buy][label]')
    submit(first, get(first), 'Page', {'Page[buy][link]': slug, 'Page[buy][label]': 'Buy now'})


def public(on):
    for i, path in enumerate(('buy','inline','timer','plain','comment')):
        page = get('/'+path, requests)
        assert page.h1.text == 'Aperture School' and page.p.text == 'Photography course · $249'
        assert str(BeautifulSoup(str(page),'html5lib')) == str(page)
        if path == 'comment':
            assert '<plandalf' in page.text and not page.select('plandalf')
        if on and i < 3:
            attr = 'data-plandalf-' + ('present','mount','promo')[i]
            node = page.select_one('['+attr+']')
            assert node and node[attr] == (slug if i < 2 else 'spring')
            assert i == 2 or node['data-plandalf-mode'] == 'test'
            assert [el['src'] for el in page.select('script[async]')] == ['https://'+host+'/js/plandalf-sdk.js']
            assert len(page.select('[data-plandalf-present],[data-plandalf-mount],[data-plandalf-promo]')) == 1
            print(node.parent if i == 0 else node)
        else:
            assert 'data-plandalf-' not in str(page) and 'plandalf-sdk' not in str(page)
        print(path,'passed')


if sys.argv[1] == 'admin':
    admin()
public(sys.argv[1] != 'off')
