FROM php:8.3-cli
WORKDIR /app
COPY . /app
RUN mkdir -p /app/storage
ENV PHP_CLI_SERVER_WORKERS=2
CMD ["sh", "-c", "php -d upload_max_filesize=50M -d post_max_size=60M -d memory_limit=384M -d max_execution_time=120 -S 0.0.0.0:${PORT:-8080}"]
