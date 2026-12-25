#!/usr/bin/env bash
# release.sh: puts one commit of this repository on the server. It runs ON THE SERVER, as root, in the clone it belongs
# to, and builds the image there; nothing is built on a laptop. The steps:
#   1. finds the commit, and refuses when the clone has local changes or the server is short of memory or disk;
#   2. builds the image demo-rentalvod:<commit> from a clean export of that commit, unless it is already here;
#   3. checks out the commit, so the files under deploy/ match the image, writes DEMO_IMAGE and starts the container;
#   4. asks it for the home page and the list of films; when one does not answer, the previous image comes back.
# The two newest images stay for a quick return. The database is sample data and is built again at every start.
# Usage: sudo deploy/release.sh <commit, tag or branch>
# Settings: DEMO_MIN_FREE_MB (memory, default 700), DEMO_MIN_DISK_MB (default 2500), DEMO_PULL=1 (newer base images).
set -euo pipefail

name=demo-rentalvod
host=rentalvod.dawidolko.pl
pages="/ /movies"

main() {
  local root deploy envfile ref sha image before before_sha
  root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
  deploy="$root/deploy"
  envfile="$deploy/.env"
  ref="${1:-}"
  cd "$root"

  case "$ref" in
    '' | -*) sed -n '2,/^set -euo/p' "${BASH_SOURCE[0]}" | sed '$d; s/^# \{0,1\}//'; return 2 ;;
  esac

  [ -f "$envfile" ] || cp "$deploy/.env.example" "$envfile"
  git diff --quiet HEAD || fail "this clone has local changes; the server never edits the code"
  sha="$(git rev-parse --verify --quiet "$ref^{commit}")" || fail "no such commit here: $ref (git fetch first)"
  image="$name:${sha:0:12}"
  before="$(sed -n 's/^DEMO_IMAGE=//p' "$envfile")"
  before_sha="$(git rev-parse HEAD)"

  build "$image" "$sha"

  if start "$sha" "$image"; then
    prune "$image" "$before"
    echo "release.sh: $image answers"
    return 0
  fi

  docker compose -f "$deploy/compose.yaml" logs --tail 40 web >&2 || true
  if [ -z "$before" ]; then fail "the first start failed; the log is above"; fi
  echo "release.sh: $image does not answer, going back to $before" >&2
  start "$before_sha" "$before" || fail "the previous image does not answer either"
  fail "back on $before"
}

fail() {
  echo "release.sh: $1" >&2
  exit 1
}

build() {
  local image=$1 sha=$2 free disk context pull=()
  if docker image inspect "$image" > /dev/null 2>&1; then return 0; fi

  free="$(awk '/^MemAvailable:/ {print int($2 / 1024)}' /proc/meminfo)"
  [ "$free" -ge "${DEMO_MIN_FREE_MB:-700}" ] || fail "only $free MB of memory free; the build needs ${DEMO_MIN_FREE_MB:-700}"
  disk="$(df -Pm "$(docker info --format '{{.DockerRootDir}}')" | awk 'NR == 2 {print $4}')"
  [ "$disk" -ge "${DEMO_MIN_DISK_MB:-2500}" ] || fail "only $disk MB of disk free; the build needs ${DEMO_MIN_DISK_MB:-2500}"

  context="$(mktemp -d)"
  # shellcheck disable=SC2064
  trap "rm -rf -- '$context'" EXIT
  git archive "$sha" | tar -x -C "$context"
  if [ "${DEMO_PULL:-0}" = 1 ]; then pull=(--pull); fi
  DOCKER_BUILDKIT=1 nice -n 10 docker build "${pull[@]}" -f "$context/deploy/Dockerfile" -t "$image" "$context"
}

start() {
  local sha=$1 image=$2 page compose=(docker compose -f "$deploy/compose.yaml")
  git checkout -q --detach "$sha" || return 1
  sed -i "s|^DEMO_IMAGE=.*|DEMO_IMAGE=$image|" "$envfile" || return 1
  "${compose[@]}" up -d --wait --wait-timeout 150 || return 1

  for page in $pages; do
    "${compose[@]}" exec -T web wget -q -O /dev/null --header "Host: $host" --header "X-Forwarded-Proto: https" "http://127.0.0.1:3000$page" || return 1
  done
}

prune() {
  local old
  docker image ls "$name" --format '{{.Repository}}:{{.Tag}}' | tail -n +3 | while IFS= read -r old; do
    if [ "$old" != "$1" ] && [ "$old" != "$2" ]; then docker image rm "$old" > /dev/null || true; fi
  done
}

main "$@"
