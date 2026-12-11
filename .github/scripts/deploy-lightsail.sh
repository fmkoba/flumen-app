#!/usr/bin/env bash
set -euo pipefail
umask 077

archive=${1:?Usage: deploy-lightsail.sh ARCHIVE}
instance=flumen-app
credentials=$(mktemp -d)
opened_port=false

cleanup() {
    local status=$?
    if "$opened_port"; then
        if ! aws lightsail close-instance-public-ports --instance-name "$instance" --port-info "$port" >/dev/null; then
            printf 'Could not remove the temporary SSH rule for %s\n' "$cidr" >&2
            status=1
        fi
    fi
    rm -rf -- "$credentials"
    exit "$status"
}

trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

aws lightsail get-instance-access-details --instance-name "$instance" --protocol ssh --output json > "$credentials/access.json"
jq -er '.accessDetails.privateKey | select(length > 0)' "$credentials/access.json" > "$credentials/key"
jq -er '.accessDetails.certKey | select(length > 0)' "$credentials/access.json" > "$credentials/key-cert.pub"
host=$(jq -er '.accessDetails.ipAddress | select(length > 0)' "$credentials/access.json")
login=$(jq -er '.accessDetails.username | select(length > 0)' "$credentials/access.json")
jq -er --arg host "$host" '
    .accessDetails.hostKeys[] |
    $host + " " + (.algorithm as $algorithm | .publicKey |
    if startswith($algorithm + " ") then . else $algorithm + " " + . end)
' "$credentials/access.json" > "$credentials/known_hosts"

runner_ip=$(curl -4 -fsS --max-time 10 https://checkip.amazonaws.com)
cidr=$(python3 -c 'import ipaddress, sys; print(f"{ipaddress.IPv4Address(sys.argv[1])}/32")' "$runner_ip")
port=$(jq -cn --arg cidr "$cidr" '{fromPort:22,toPort:22,protocol:"tcp",cidrs:[$cidr]}')
ports=$(aws lightsail get-instance-port-states --instance-name "$instance" --output json)
if ! jq -e --arg cidr "$cidr" 'any(.portStates[]; .state == "open" and .protocol == "tcp" and .fromPort == 22 and .toPort == 22 and ((.cidrs // []) | index($cidr) != null))' <<< "$ports" >/dev/null; then
    opened_port=true
    aws lightsail open-instance-public-ports --instance-name "$instance" --port-info "$port" >/dev/null
fi

ssh -F /dev/null -i "$credentials/key" \
    -o "CertificateFile=$credentials/key-cert.pub" \
    -o "UserKnownHostsFile=$credentials/known_hosts" \
    -o GlobalKnownHostsFile=/dev/null -o StrictHostKeyChecking=yes \
    -o IdentitiesOnly=yes -o BatchMode=yes -o ConnectTimeout=15 \
    "$login@$host" '
        set -eu
        stage=$(mktemp -d /tmp/flumen-ci.XXXXXX)
        trap '"'"'rm -rf -- "$stage"'"'"' EXIT
        tar -xzf - -C "$stage"
        bash "$stage/deploy-release.sh" "$stage/app" "$(cat "$stage/revision")"
    ' < "$archive"
