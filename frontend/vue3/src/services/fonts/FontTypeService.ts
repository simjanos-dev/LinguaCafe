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

    async uploadFontType(
        fontFile: File,
        name: string,
        languages: string[]
    ): Promise<ApiCallResult<void>> {
        try {
            const formData = new FormData()
            formData.append('fontFile', fontFile)
            formData.append('name', name)
            languages.forEach(language => formData.append('languages[]', language))

            const response = await axios({
                method: 'POST',
                url: '/api/admin/fonts/store',
                data: formData,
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

    async updateFontType(
        id: number,
        name: string,
        languages: string[]
    ): Promise<ApiCallResult<void>> {
        try {
            const response = await axios({
                method: 'POST',
                url: `/api/admin/fonts/${id}`,
                data: { name, languages },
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

    async deleteFontType(id: number): Promise<ApiCallResult<void>> {
        try {
            const response = await axios({
                method: 'DELETE',
                url: `/api/admin/fonts/${id}`,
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
