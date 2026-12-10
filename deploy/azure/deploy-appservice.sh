#!/usr/bin/env bash
# Deploys the Laravel system to Azure App Service (Linux, custom container) with Azure Container Registry.
# The image is built IN AZURE (az acr build), so you do not need Docker on your laptop.
# Run from Azure Cloud Shell (Bash) or any machine with the Azure CLI after `az login`, inside the project folder:
#   bash deploy/azure/deploy-appservice.sh
# Re-run it to deploy a new version (it rebuilds the image and restarts the app).
set -euo pipefail
cd "$(dirname "$0")/../.."

RG=${RG:-jobmatch-rg}
LOCATION=${LOCATION:-southeastasia}
SUFFIX=${SUFFIX:-wcc$(printf '%04d' $((RANDOM % 10000)))}
ACR=${ACR:-jobmatchacr$SUFFIX}          # letters and digits only, globally unique
PLAN=${PLAN:-jobmatch-laravel-plan}
APP=${APP:-jobmatch-laravel-$SUFFIX}    # becomes https://$APP.azurewebsites.net
SKU=${SKU:-B1}
IMAGE=jobmatch-laravel:latest
STATE=deploy/azure/.deploy-state         # remembers names between runs (not secret)

if [[ -f $STATE ]]; then source "$STATE"; else
  printf 'RG=%s\nLOCATION=%s\nACR=%s\nPLAN=%s\nAPP=%s\n' "$RG" "$LOCATION" "$ACR" "$PLAN" "$APP" > "$STATE"
fi

echo "Resource group $RG · registry $ACR · app $APP"
az group create -n "$RG" -l "$LOCATION" -o none
az acr show -n "$ACR" -o none 2>/dev/null || az acr create -g "$RG" -n "$ACR" --sku Basic --admin-enabled true -o none
az acr build -r "$ACR" -t "$IMAGE" .

az appservice plan show -g "$RG" -n "$PLAN" -o none 2>/dev/null \
  || az appservice plan create -g "$RG" -n "$PLAN" --is-linux --sku "$SKU" -o none
REG_USER=$(az acr credential show -n "$ACR" --query username -o tsv)
REG_PASS=$(az acr credential show -n "$ACR" --query 'passwords[0].value' -o tsv)
if ! az webapp show -g "$RG" -n "$APP" -o none 2>/dev/null; then
  az webapp create -g "$RG" -p "$PLAN" -n "$APP" --container-image-name "$ACR.azurecr.io/$IMAGE" \
    --container-registry-user "$REG_USER" --container-registry-password "$REG_PASS" -o none
  # First deployment: generate the app key once and keep it in App Service settings.
  APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
  az webapp config appsettings set -g "$RG" -n "$APP" -o none --settings \
    APP_KEY="$APP_KEY" APP_URL="https://$APP.azurewebsites.net" \
    WEBSITES_PORT=8080 WEBSITES_ENABLE_APP_SERVICE_STORAGE=true DATA_DIR=/home/jobmatch \
    MAIL_MAILER=log MAIL_FROM_ADDRESS="no-reply@$APP.azurewebsites.net" MAIL_FROM_NAME=JobMatchAI
  az webapp update -g "$RG" -n "$APP" --https-only true -o none
  az webapp config set -g "$RG" -n "$APP" --always-on true --ftps-state Disabled -o none
else
  az webapp config container set -g "$RG" -n "$APP" --container-image-name "$ACR.azurecr.io/$IMAGE" \
    --container-registry-url "https://$ACR.azurecr.io" \
    --container-registry-user "$REG_USER" --container-registry-password "$REG_PASS" -o none
fi
az webapp restart -g "$RG" -n "$APP" -o none

echo
echo "Deployed: https://$APP.azurewebsites.net  (first start takes 1-3 minutes)"
echo "Next: set SMTP and the first Career Center admin (see deploy/azure/README.md, steps 3-4)."
