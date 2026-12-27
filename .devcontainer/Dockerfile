# The container in which Claude Code works: the base image of the environment manager with
# PHP 8.2 and Composer. Add further tools and PHP extensions here.
ARG AGENT_IMAGE
FROM ${AGENT_IMAGE}
USER root
RUN apt-get update \
 && apt-get install -y --no-install-recommends php-cli php-curl php-intl php-mbstring php-mysql php-xml php-zip \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
USER agent
