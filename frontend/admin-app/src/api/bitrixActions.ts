import {collectErrorsFromPayload} from '@/utils/apiErrors'

export async function runAction<T>(
    action: string,
    data: Record<string, unknown> = {},
    fallbackMessage: string,
): Promise<T> {
    if (!action || typeof BX?.ajax?.runAction !== 'function') {
        throw new Error(fallbackMessage)
    }

    try {
        const response = await BX.ajax.runAction(action, {data});
        return response.data as T;

    } catch (response) {
        const actionErrors = collectErrorsFromPayload(response);

        if (actionErrors.length > 0) {
          throw {errors: actionErrors}
        } else {
          throw {
            errors: [
              {
                code: "UNKNOWN",
                message: "Unknown error"
              }
            ]
          }
        }
    }
}
