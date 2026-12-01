# Dev-oriented image: runs the Vite dev server with HMR against a bind
# mount of the source (see docker-compose.yml), not a production build.
# A production image would be a short `npm run build` stage copied into
# an nginx image - straightforward, just not what local development needs.
FROM node:22-alpine

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci && npm cache clean --force

COPY . .

EXPOSE 5173

CMD ["npm", "run", "dev", "--", "--host", "0.0.0.0", "--port", "5173"]
