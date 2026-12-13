from pathlib import Path
import tempfile, shutil, tarfile, subprocess, os, hashlib

source = Path(__file__).resolve().parents[1]
with tempfile.TemporaryDirectory(prefix='nfcom-install-fixture-') as temp:
    root = Path(temp)
    mk = root/'mk-auth'
    native = mk/'print_pdf/nfcom/modelo01'
    addon = mk/'admin/addons/gerador_nf_dici'
    native.mkdir(parents=True); addon.mkdir(parents=True)
    (mk/'include').mkdir()
    (mk/'include/conexao.php').write_text('<?php // fixture only')
    (mk/'admin/sessao_admin.hhvm').write_text('<?php // native gate fixture')
    (native/'nota.html').write_text('BF-NFCOM-XML-FIX-v1.1 preserved native note')
    (native/'topo.html').write_text('native patched header')
    (addon/'bf-nfcom-xml-fix.js').write_text('emergency patch preserved')
    (mk/'admin/addons/addon.js').write_text('// existing provider menu\n')
    before = {p.name: p.read_bytes() for p in native.iterdir()}
    package = root/'mkauth-gerador-nfcom-fixture'
    shutil.copytree(source, package)
    (package/'rel_trafego').mkdir(exist_ok=True)
    (package/'rel_trafego/index.php').write_text('<?php // fixture only')
    archive = root/'source.tar.gz'
    with tarfile.open(archive, 'w:gz') as tar: tar.add(package, arcname=package.name)
    installer = root/'install.sh'
    installer.write_text((source/'install.sh').read_text().replace('MK_ROOT="/opt/mk-auth"', 'MK_ROOT="' + str(mk) + '"').replace('MAIL_ROOT="/var/lib/mkauth-nfcom-mail"', 'MAIL_ROOT="' + str(root/'mail') + '"'))
    tools = root/'bin'; tools.mkdir()
    curl = tools/'curl'
    curl.write_text('#!/bin/sh\nwhile [ "$1" != "-o" ]; do shift; done\nshift\ncp "$FIXTURE_ARCHIVE" "$1"\n')
    curl.chmod(0o755)
    mailstate=root/'mail';mailstate.mkdir();(mailstate/'print-layout.json').write_text('{"layout":"moc"}')
    env = dict(os.environ, PATH=str(tools)+os.pathsep+os.environ['PATH'], FIXTURE_ARCHIVE=str(archive))
    for iteration in range(2):
        subprocess.run(['sh', str(installer)], env=env, check=True, stdout=subprocess.DEVNULL)
        assert {p.name:p.read_bytes() for p in native.iterdir()} == before
        assert (addon/'bf-nfcom-xml-fix.js').read_text() == 'emergency patch preserved'
        assert (addon/'.installed-version').read_text().strip() == (source/'VERSION').read_text().strip()
        menu = (mk/'admin/addons/addon.js').read_text()
        assert menu.count('addons/gerador_nf_dici/index.hhvm') == 1
        assert menu.count('addons/rel_trafego/') == 1
        assert (mailstate/'print-layout.json').read_text()=='{"layout":"moc"}'
        if iteration == 0: (addon/'rollback-sentinel').write_text('restore-me')
    assert not (addon/'rollback-sentinel').exists()
    (mailstate/'print-layout.json').write_text('{"layout":"classic"}')
    subprocess.run(['sh', str(installer), '--rollback', 'latest'], env=env, check=True, stdout=subprocess.DEVNULL)
    assert (mailstate/'print-layout.json').read_text()=='{"layout":"moc"}'
    assert (addon/'rollback-sentinel').read_text() == 'restore-me'
    assert {p.name:p.read_bytes() for p in native.iterdir()} == before
print('OK: duas atualizacoes idempotentes, patch BF V1.1, layout nativo e rollback preservados em fixture isolada.')
