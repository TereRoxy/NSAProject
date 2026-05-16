#!/bin/bash
# setup.sh - Prepares the environment for the NSA Project

echo "Generating SSL Certificates..."
mkdir -p certs
openssl req -x509 -newkey rsa:4096 -keyout certs/key.pem -out certs/cert.pem -sha256 -days 365 -nodes -subj "/CN=nsaproject.local"

echo "Environment ready! Run 'docker compose up -d' to start."
