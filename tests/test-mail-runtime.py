from pathlib import Path
import tempfile,subprocess,os
source=Path(__file__).resolve().parents[1]/'scripts/install-mail-runtime.py'
with tempfile.TemporaryDirectory(prefix='bf-mail-runtime-fixture-') as tmp:
 root=Path(tmp); state=root/'state'; cron=root/'cron'; local=root/'apparmor/local/mail'; admin=root/'apparmor/admin'; central=root/'apparmor/central'
 local.parent.mkdir(parents=True); original='profile fixture {\n  audit deny network inet,\n}\n'
 admin.write_text(original);central.write_text(original)
 parser=root/'parser';parser.write_text('#!/bin/sh\nexit 0\n');parser.chmod(0o755)
 text=source.read_text()
 for old,new in [('/var/lib/mkauth-nfcom-mail',state),('/etc/cron.d/mkauth-nfcom-mail',cron),('/etc/apparmor.d/local/mkauth-nfcom-mail-state',local),('/etc/apparmor.d/sistema.php-admin',admin),('/etc/apparmor.d/sistema.php-central',central),('/sbin/apparmor_parser',parser)]:text=text.replace(old,str(new))
 text=text.replace("'_etc_cron.d_mkauth-nfcom-mail.absent'",repr(str(cron).replace('/','_')+'.absent'))
 script=root/'runtime.py';script.write_text(text)
 first=root/'backup1';second=root/'backup2'
 subprocess.run(['python3',str(script),str(first)],check=True,stdout=subprocess.DEVNULL)
 for p in [admin,central]:assert p.read_text().replace('  #include if exists <local/mkauth-nfcom-mail-state>\n','')==original
 assert (state/'queue-enabled').is_file() and 'www-data' in cron.read_text()
 sentinel=state/'queue'/'pending.json';sentinel.write_text('preserve pending record')
 subprocess.run(['python3',str(script),str(second)],check=True,stdout=subprocess.DEVNULL)
 assert admin.read_text().count('local/mkauth-nfcom-mail-state')==1
 subprocess.run(['python3',str(script),'--rollback',str(second)],check=True)
 assert cron.exists() and (state/'queue-enabled').exists()
 subprocess.run(['python3',str(script),'--rollback',str(first)],check=True)
 assert admin.read_text()==original and central.read_text()==original
 assert not cron.exists() and not local.exists() and not (state/'queue-enabled').exists()
 assert sentinel.read_text()=='preserve pending record'
 print('OK: runtime idempotente, restricao de rede preservada, rollback de cron/perfis e registros pendentes mantidos.')
