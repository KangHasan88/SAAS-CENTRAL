# Module Adapter Contract

This is the stable contract for adding future SaaS modules, either embedded in
the main Laravel application or remote on a separate service/VPS.

## Registry Identity

- `key`: stable lowercase technical key. Never rename after tenant data exists.
- `name`: human-readable module name.
- `deployment_mode`: `embedded` or `remote`.
- `manifest`: JSON object describing feature, permission, navigation, and
  transaction metadata.

## Manifest Shape

Minimal:

```json
{
  "contract_version": "1.0",
  "version": "1.0.0",
  "features": ["members", "savings"]
}
```

Recommended:

```json
{
  "contract_version": "1.0",
  "version": "1.0.0",
  "features": [
    {
      "key": "members",
      "label": "Members",
      "description": "Kelola data anggota.",
      "default": true
    }
  ],
  "permissions": [
    {
      "key": "member_approve",
      "label": "Approve member",
      "description": "Boleh approve data anggota."
    }
  ],
  "transaction_sections": [
    {
      "key": "member_requests",
      "title": "Member requests",
      "description": "Workflow pendaftaran anggota."
    }
  ],
  "navigation": [
    {
      "label": "Members",
      "icon": "bi-people"
    }
  ]
}
```

## Embedded Module Requirements

- Implement `App\Modules\Contracts\ModuleDefinition`.
- Install schema only through the tenant-module connection passed to
  `install(TenantModule $assignment, string $connection)`.
- Never read tenant/module IDs from request input for DB or storage selection.
- Use Central tenant-module entitlement and tenant auth middleware.
- Store attachments only through tenant-module storage boundaries.

## Remote Module Requirements

- Accept launch only through signed context from Central.
- Verify launch locally with the dedicated launch secret or call
  `POST /module-launch/verify`.
- Provision its own DB/storage, then send a signed provisioning callback.
- Send signed health callbacks so Central can block `down` modules.
- Never log signatures, DSN secrets, or raw tenant credentials.

## Versioning Rules

- `contract_version` describes the Central-module contract shape.
- `version` describes the module implementation release.
- Breaking module data changes must bump `schemaVersion()` for embedded modules
  or the remote service migration version for remote modules.
- Central stores normalized manifest data and rejects invalid manifest shapes.
