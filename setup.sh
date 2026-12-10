#!/bin/bash
# Linux/macOS setup: copies project into XAMPP htdocs and imports the database.
# Prerequisite: XAMPP installed and Apache + MySQL started.  Run: bash setup.sh
set -e
SRC="$(cd "$(dirname "$0")" && pwd)"
if [ -d /opt/lampp ]; then
  XAMPP=/opt/lampp; DEST=$XAMPP/htdocs/food-management-system; MYSQL=$XAMPP/bin/mysql
elif [ -d /Applications/XAMPP/xamppfiles ]; then
  XAMPP=/Applications/XAMPP/xamppfiles; DEST=$XAMPP/htdocs/food-management-system; MYSQL=$XAMPP/bin/mysql
else
  echo "XAMPP not found (looked in /opt/lampp and /Applications/XAMPP)."; exit 1
fi
sudo mkdir -p "$DEST"
sudo cp -r "$SRC"/. "$DEST"/
sudo rm -rf "$DEST/.git"
sudo chmod -R 777 "$DEST/uploads"
sudo "$MYSQL" -u root < "$DEST/database.sql" || { echo "DB import failed - is MySQL started in XAMPP?"; exit 1; }
echo
echo "Done! Open http://localhost/food-management-system/"
echo "Admin: admin@food.com / Admin@123"
