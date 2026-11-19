# Set the base image. The slim variant is enough for Vite (all native modules are
# prebuilt); the full one adds hundreds of unused build libraries and their CVEs.
FROM node:26.13.1-trixie-slim

# Pick up Debian security fixes published after the base image was built
RUN apt-get update && apt-get upgrade -y && rm -rf /var/lib/apt/lists/*

# Node 26.13.1's bundled npm 11.20.0 has CVEs in its internal deps; 12.2.3 fixes most
RUN npm install -g npm@12.2.3 --no-audit --no-fund

# Set working directory
WORKDIR /var/www

# Copy `package.json` and `package-lock.json`
COPY package*.json ./

# Install project dependencies (reproducible install from the lockfile)
RUN npm ci

# Copy project files into the docker image
COPY . .

# Expose the port Vite runs on
EXPOSE 3000

# Start the Vite server
CMD ["npm", "run", "dev"]
