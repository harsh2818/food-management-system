#!/bin/bash
# Linux only: copies this project into XAMPP's htdocs. Run:  bash deploy-to-xampp.sh
DEST=/opt/lampp/htdocs/food-management-system
SRC="$(cd "$(dirname "$0")" && pwd)"
sudo mkdir -p "$DEST"
sudo cp -r "$SRC"/. "$DEST"/
sudo chmod -R 777 "$DEST/uploads"
echo "Deployed to $DEST -> http://localhost/food-management-system/"
