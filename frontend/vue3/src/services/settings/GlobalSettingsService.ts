import axios from 'axios'
import ApiCallService from '@services/ApiCallService'

import type { ApiCallResult } from '@lctypes/apicall/ApiCallResult'
import type { LaravelResource } from '@lctypes/apicall/LaravelResource'

export default class GlobalSettingsService {
    apiCallService: ApiCallService

    constructor() {
        this.apiCallService = new ApiCallService()
    }

    async getSettings<T extends object>(settingNames: (keyof T)[]): Promise<ApiCallResult<T>> {
        try {
            const response = await axios<LaravelResource<T>>({
                method: 'POST',
                url: '/api/admin/settings',
                data: { settingNames },
            })

            return {
                ok: true,
                data: response.data.data,
                status: response.status,
            }
        } catch (error: any) {
            return {
                ok: false,
                error: error ?? null,
                errorMessages: this.apiCallService.getErrorMessages(error),
                status: error?.response?.status ?? null,
            }
        }
    }

    async updateSettings(settings: object): Promise<ApiCallResult<void>> {
        try {
            const response = await axios({
                method: 'POST',
                url: '/api/admin/settings/update',
                data: { settings },
            })

            return {
                ok: true,
                status: response.status,
            }
        } catch (error: any) {
            return {
                ok: false,
                error: error ?? null,
                errorMessages: this.apiCallService.getErrorMessages(error),
                status: error?.response?.status ?? null,
            }
        }
    }
}
