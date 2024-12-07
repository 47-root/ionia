# Use the official Node.js LTS image
FROM node:18

# Set the working directory inside the container
WORKDIR /usr/src/app

# Copy the application folder into the container
COPY ./app /usr/src/app

# Run npm install after copying the files
RUN npm install

# Expose the application port
EXPOSE 3000

# Start the application
CMD [ "npm", "run", "dev" ]