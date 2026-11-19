FROM nginx:1.31.9-alpine3.24

# Pick up Alpine security fixes published after the base image was built
# (nginx itself stays put: it is version-pinned in /etc/apk/world).
RUN apk upgrade --no-cache

# Remove default conf
RUN rm /etc/nginx/conf.d/default.conf

# Copy config directly (no template processing)
COPY docker/nginx/nginx-dev.conf /etc/nginx/conf.d/default.conf

# Start normally
CMD ["nginx", "-g", "daemon off;"]
