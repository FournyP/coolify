---
type: added
---
`chown` and `chmod` fields on the API endpoints that create and update a file storage of an application, database, or service ([#13024](https://github.com/coollabsio/coolify/discussions/13024))

- They set the owner and the octal mode of a file that Coolify writes on the server, for example `999:999` and `0600` for a TLS key. They need a token with the `deploy` ability, and they are not valid for directory and host file mounts
