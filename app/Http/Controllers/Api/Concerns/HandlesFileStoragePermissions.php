<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\LocalFileVolume;
use App\Models\LocalPersistentVolume;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The owner (`chown`) and mode (`chmod`) of a file storage. Coolify sets them each time it writes the
 * file on the server, so they apply only to a file that Coolify writes: not to a directory mount, and
 * not to a host file mount, which Coolify never changes.
 */
trait HandlesFileStoragePermissions
{
    use RequiresDeployAbility;

    /**
     * @return list<string>
     */
    private function requestedFilePermissionFields(Request $request): array
    {
        return array_values(array_intersect(['chown', 'chmod'], array_keys($request->all())));
    }

    private function filePermissionsNotValidResponse(Request $request, bool $isDirectory, bool $isHostFile): ?JsonResponse
    {
        $fields = $this->requestedFilePermissionFields($request);
        if ($fields === [] || (! $isDirectory && ! $isHostFile)) {
            return null;
        }
        $kind = $isDirectory ? 'directory mounts' : 'host file mounts';

        return response()->json([
            'message' => 'Validation failed.',
            'errors' => collect($fields)->mapWithKeys(fn ($field) => [$field => "Field '{$field}' is not valid for {$kind}."]),
        ], 422);
    }

    /**
     * Coolify sets the owner and mode on the server right away, like a content change, so a new or
     * changed value needs the deploy permission.
     */
    private function filePermissionChangeForbiddenResponse(Request $request, LocalFileVolume|LocalPersistentVolume|null $storage = null): ?JsonResponse
    {
        if ($storage instanceof LocalPersistentVolume) {
            return null;
        }
        foreach ($this->requestedFilePermissionFields($request) as $field) {
            if ($request->input($field) !== $storage?->{$field}) {
                return $this->deployAbilityForbiddenResponse($request, 'Coolify sets the owner and mode of the file on the server immediately, so it needs a token with the deploy permission.');
            }
        }

        return null;
    }
}
