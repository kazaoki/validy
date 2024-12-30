FROM adminer:latest

USER root

RUN apt update \
    && apt install -y socat tzdata \
    && apt clean \
    && ln -sf /usr/share/zoneinfo/Asia/Tokyo /etc/localtime \
    && echo "Asia/Tokyo" > /etc/timezone \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

USER adminer
