import axios from 'axios'
import ApiCallService from '@services/ApiCallService'

import type { ApiCallResult } from '@lctypes/apicall/ApiCallResult'
import type { LaravelResource } from '@lctypes/apicall/LaravelResource'
import type { DeeplUsage } from '@lctypes/dictionaries/DeeplUsage'

export default class DeeplService {
    apiCallService: ApiCallService

    constructor() {
        this.apiCallService = new ApiCallService()
    }

    async getDeeplUsage(): Promise<ApiCallResult<DeeplUsage>> {
        try {
            const response = await axios<LaravelResource<DeeplUsage>>({
                method: 'GET',
                url: '/api/admin/dictionaries/deepl/usage',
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
}
