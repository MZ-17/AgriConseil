# Web client API configuration

The React client should use a shared Axios instance for every API request so
Sanctum cookies and the CSRF cookie are sent consistently:

```ts
import axios from 'axios';

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL ?? 'http://localhost:8081/api/v1',
  withCredentials: true,
  withXSRFToken: true,
});
```

Set `VITE_API_BASE_URL` to `http://localhost:8081/api/v1` for local development.
The Web application has not been scaffolded in this repository yet; use this
shared client rather than calling Axios directly from individual screens.
