ARG MAILDEV_VERSION=2.1.0

FROM node:20-alpine

ARG MAILDEV_VERSION

RUN apk add --no-cache --virtual .build-deps python3 make g++ \
    && npm install -g maildev@${MAILDEV_VERSION} iconv --foreground-scripts \
    && npm cache clean --force \
    && apk del .build-deps

EXPOSE 1080 1025

ENTRYPOINT ["maildev"]
