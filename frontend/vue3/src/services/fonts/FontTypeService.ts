import axios from 'axios'
import ApiCallService from '@services/ApiCallService'

import type { ApiCallResult } from '@lctypes/apicall/ApiCallResult'
import type { LaravelResource } from '@lctypes/apicall/LaravelResource'
import type { FontType } from '@lctypes/fonts/FontType'

export default class FontTypeService {
    apiCallService: ApiCallService

    constructor() {
        this.apiCallService = new ApiCallService()
    }

    async getFontTypes(): Promise<ApiCallResult<FontType[]>> {
        try {
            const response = await axios<LaravelResource<FontType[]>>({
                method: 'GET',
                url: '/api/admin/fonts',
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
