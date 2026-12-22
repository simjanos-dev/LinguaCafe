import axios from 'axios'
import ApiCallService from '@services/ApiCallService'

import type { ApiCallResult } from '@src/types/apicall/ApiCallResult'
import type { LaravelResource } from '@lctypes/apicall/LaravelResource'
import type { SupportedDictionaryFile } from '@lctypes/dictionaries/SupportedDictionaryFile'

export default class ImportDictionaryService {
    apiCallService: ApiCallService

    constructor() {
        this.apiCallService = new ApiCallService()
    }

    // data is null if the file is not a supported dictionary file
    async validateSupportedDictionaryFile(
        dictionaryFile: File
    ): Promise<ApiCallResult<null | SupportedDictionaryFile>> {
        try {
            const formData = new FormData()
            formData.append('dictionaryFile', dictionaryFile)

            const response = await axios<LaravelResource<null | SupportedDictionaryFile>>({
                method: 'POST',
                url: '/api/admin/dictionaries/import/validate',
                data: formData,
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

    async importSupportedDictionary(
        dictionary: SupportedDictionaryFile
    ): Promise<ApiCallResult<void>> {
        try {
            const response = await axios({
                method: 'POST',
                url: '/api/admin/dictionaries/import',
                data: {
                    dictionarySourceLanguage: dictionary.sourceLanguage,
                    dictionaryTargetLanguage: dictionary.targetLanguage,
                    dictionaryName: dictionary.name,
                    dictionaryDatabaseName: dictionary.databaseName,
                    dictionaryFileName: dictionary.fileName,
                },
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
