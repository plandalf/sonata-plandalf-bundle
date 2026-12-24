#!/bin/sh
set -eu
cd "$(dirname "$0")"
export COMPOSER_HOME="$PWD/.sandbox/composer" COMPOSER_DISABLE_NETWORK=1
composer_local() { php84 "$(command -v composer)" "$@"; }
composer_local validate --strict
for php in php82 php83 php84; do
  if command -v "$php" >/dev/null; then
    "$php" tests/unit.php "$@"
    for source in src/*.php src/*/*.php; do "$php" -l "$source" >/dev/null; done
  fi
done
mkdir -p dist
target=dist/sonata-plandalf-bundle-1.0.0.zip
zip -q -FS -r "$target" composer.json src templates LICENSE logo.png README.md CHANGELOG.md
python3 - "$target" <<'PY'
import sys, zipfile
with zipfile.ZipFile(sys.argv[1]) as z:
    for path in z.namelist():
        assert not path.startswith('/') and not any(t in path for t in ('..','sandbox','STORE.md','.sh'))
        assert b'/Users/' not in z.read(path) and b'/private/tmp/' not in z.read(path)
PY
unzip -oq "$target" -d .sandbox/package
trap './sandbox.sh stop' EXIT
if ! test -d .sandbox/site/vendor/plandalf/sonata-plandalf-bundle; then set -- install reinstall uninstall restore; else set -- remove install reinstall uninstall restore; fi
for phase do
  (
    cd .sandbox/site
    case "$phase" in
      remove|uninstall) composer_local remove plandalf/sonata-plandalf-bundle -n --no-audit;;
      reinstall) composer_local reinstall plandalf/sonata-plandalf-bundle -n;;
      *) composer_local require plandalf/sonata-plandalf-bundle:^1.0 -n --no-audit;;
    esac
    php84 console cache:clear
    php84 console cache:warmup
    php84 console lint:container
    if test -d vendor/plandalf/sonata-plandalf-bundle; then
      php84 console lint:twig vendor/plandalf/sonata-plandalf-bundle/templates
      php84 console debug:router | grep admin_plandalf
    fi
  )
  ./sandbox.sh start
  case "$phase" in
    remove|uninstall) state=off;;
    install) state=admin;;
    *) state=on;;
  esac
  .sandbox/venv/bin/python tests/dashboard.py "$state"
  ./sandbox.sh stop
  echo "$phase passed"
done
