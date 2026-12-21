#!/usr/bin/env python3
"""Private queue + least-privilege CLI worker; no web SMTP/network exceptions."""
import sys,os,pwd,shutil,subprocess
from pathlib import Path
if os.geteuid()!=0:raise SystemExit('Execute como root')
parser=shutil.which('apparmor_parser')
if not parser:
 parser=next((str(p) for p in [Path('/sbin/apparmor_parser'),Path('/usr/sbin/apparmor_parser')] if p.is_file() and os.access(p,os.X_OK)),None)
def php_profiles_active():
 seen=False
 for comm in Path('/proc').glob('[0-9]*/comm'):
  try:
   if 'php-fpm' not in comm.read_text():continue
   label=(comm.parent/'attr/current').read_text().strip();seen=True
  except FileNotFoundError:continue
  except OSError:return True
  if label!='unconfined':return True
 if seen:return False
 profiles=Path('/sys/kernel/security/apparmor/profiles')
 try:return any('/opt/mk-auth/' in line and '/php-' in line for line in profiles.read_text().splitlines())
 except FileNotFoundError:return False
 except OSError:raise RuntimeError('Nao foi possivel verificar os perfis AppArmor ativos.')
def preflight():
 if not parser and php_profiles_active():raise RuntimeError('apparmor_parser ausente com perfis PHP ativos. Instale a ferramenta AppArmor antes de atualizar.')
if sys.argv[1]=='--preflight':preflight();raise SystemExit(0)
def restore(folder):
 targets=[Path('/etc/cron.d/mkauth-nfcom-mail'),Path('/etc/apparmor.d/local/mkauth-nfcom-mail-state'),Path('/etc/apparmor.d/sistema.php-admin'),Path('/etc/apparmor.d/sistema.php-central')]
 for p in targets:
  old=folder/str(p).replace('/','_')
  if old.is_file():shutil.copy2(old,p)
  elif (folder/(old.name+'.absent')).exists() and p.exists():p.unlink()
 preflight()
 for p in targets[2:]:
  if parser and (folder/str(p).replace('/','_')).is_file():subprocess.run([parser,'-r',str(p)],check=True)
 if (folder/'_etc_cron.d_mkauth-nfcom-mail.absent').exists():
  flag=Path('/var/lib/mkauth-nfcom-mail/queue-enabled')
  if flag.exists():flag.unlink()
if sys.argv[1]=='--rollback':restore(Path(sys.argv[2])/'mail-runtime');raise SystemExit(0)
preflight()
backup=Path(sys.argv[1])/'mail-runtime';backup.mkdir(parents=True,exist_ok=True,mode=0o700)
shutil.copy2(__file__,backup/'restore-runtime.py')
def abort(kind,error,trace):
 try:restore(backup)
 finally:sys.__excepthook__(kind,error,trace)
sys.excepthook=abort
root=Path('/var/lib/mkauth-nfcom-mail');user=pwd.getpwnam('www-data')
for p in [root,root/'queue',root/'receipts']:
 p.mkdir(parents=True,exist_ok=True,mode=0o700)
 if p.is_symlink():raise SystemExit('Diretorio privado invalido')
 os.chmod(p,0o700);os.chown(p,user.pw_uid,user.pw_gid)
def save(p):
 name=str(p).replace('/','_')
 if p.exists():shutil.copy2(p,backup/name)
 else:(backup/(name+'.absent')).touch()
local=Path('/etc/apparmor.d/local/mkauth-nfcom-mail-state')
profiles=[p for p in [Path('/etc/apparmor.d/sistema.php-admin'),Path('/etc/apparmor.d/sistema.php-central')] if p.is_file()]
if profiles and parser:
 save(local);local.parent.mkdir(exist_ok=True)
 local.write_text('  owner /var/lib/mkauth-nfcom-mail/ rw,\n  owner /var/lib/mkauth-nfcom-mail/** rwk,\n')
 os.chmod(local,0o644)
 marker='  #include if exists <local/mkauth-nfcom-mail-state>'
 for profile in profiles:
  save(profile);text=profile.read_text()
  if marker not in text:
   at=text.rfind('}')
   if at<0:raise SystemExit('Perfil AppArmor nao reconhecido')
   profile.write_text(text[:at]+marker+'\n'+text[at:])
  subprocess.run([parser,'-Q',str(profile)],check=True)
  subprocess.run([parser,'-r',str(profile)],check=True)
elif profiles:
 print('AppArmor sem perfis PHP ativos e sem parser; arquivos de perfil preservados.')
cron=Path('/etc/cron.d/mkauth-nfcom-mail');save(cron)
cron.write_text('SHELL=/bin/sh\nPATH=/usr/sbin:/usr/bin:/sbin:/bin\n* * * * * www-data /usr/bin/timeout 90 /usr/bin/php /opt/mk-auth/admin/addons/gerador_nf_dici/nfcom_mail_worker.php --watch >/dev/null 2>&1\n')
os.chmod(cron,0o644)
enabled=root/'queue-enabled';enabled.touch();os.chmod(enabled,0o600);os.chown(enabled,user.pw_uid,user.pw_gid)
print('Fila privada instalada; worker www-data; restricoes de rede web preservadas.')
