FROM --platform=linux/amd64 odoo:10.0

USER root

# Switch Debian Stretch repositories to archive.debian.org if apt is ever needed,
# and install only the 2 missing Python 2.7 packages required by custom modules:
#   - qrcode (used by sis_test)
#   - oauthlib (used by restapi)
# Both six and Pillow are already installed in odoo:10.0.
RUN set -ex; \
    if ! command -v pip >/dev/null 2>&1; then \
        sed -i -e 's|http://deb.debian.org/debian|http://archive.debian.org/debian|g' \
               -e 's|http://security.debian.org/debian-security|http://archive.debian.org/debian-security|g' \
               -e '/stretch-updates/d' /etc/apt/sources.list; \
        apt-get -o Acquire::Check-Valid-Until=false update; \
        apt-get install -y --no-install-recommends python-pip; \
        rm -rf /var/lib/apt/lists/*; \
    fi; \
    pip install --no-deps qrcode==6.1 oauthlib==2.1.0 xlrd==1.2.0; \
    rm -rf /root/.cache

USER odoo
