# ==========================================
# Stage 1: Build Frontend Assets (Vue 3 + Vite)
# ==========================================
FROM node:22.22-alpine3.23 AS builder

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .

ARG VITE_API_BASE_URL=/api
ENV VITE_API_BASE_URL=$VITE_API_BASE_URL

RUN npm run build

# ==========================================
# Stage 2: Unprivileged Non-Root Nginx Server
# ==========================================
FROM nginxinc/nginx-unprivileged:1-alpine3.24 AS production

USER root
RUN apk upgrade --no-cache

COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=builder --chown=nginx:nginx /app/dist /usr/share/nginx/html

USER nginx

EXPOSE 8080

CMD ["nginx", "-g", "daemon off;"]
