import { computed, ref, type Ref } from 'vue'
import type { FormInstance } from 'element-plus'

/**
 * Splits one el-form into steps: `next()` validates only the current step's
 * fields, and `jumpToField()` reopens the step that holds a server error.
 */
export function useWizard(formRef: Ref<FormInstance | undefined>, stepFields: string[][]) {
  const step = ref(0)
  const isLast = computed(() => step.value === stepFields.length - 1)

  async function validateStep(): Promise<boolean> {
    const fields = stepFields[step.value] ?? []
    if (!fields.length || !formRef.value) return true
    return formRef.value.validateField(fields).then(
      () => true,
      () => false,
    )
  }

  async function next(): Promise<boolean> {
    if (!(await validateStep())) return false
    if (!isLast.value) step.value++
    return true
  }

  function back(): void {
    if (step.value > 0) step.value--
  }

  function jumpToField(fields: string[]): void {
    const index = stepFields.findIndex((list) => list.some((f) => fields.includes(f)))
    if (index >= 0) step.value = index
  }

  return { step, isLast, next, back, validateStep, jumpToField }
}
