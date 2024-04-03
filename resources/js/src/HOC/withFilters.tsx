import React, { useEffect } from 'react'
import { useAppDispatch, useAppSelector } from '../redux/store'
import { FilterState, getFilters } from '../redux/slices/FilterSlice'

/**
 * HOC that adds an `isVisible` prop that stops a component from rendering if
 * `isVisible===false`
 * @param WrappedComponent component to be selectively hidden
 * @returns null if `isVisible` is false
 */
export function withFilters<P>(WrappedComponent: React.ComponentType<P>) {

  const AppServiceControlled = (
    props: P & FilterState,
  ) => {
    
    const dispatch = useAppDispatch()
    const { loading, filters, error } = useAppSelector((state) => state.filterReducer)

    useEffect(() => {
      if (loading == null) {
        dispatch(getFilters())
      }
    }, [dispatch, loading])

    return (
      <WrappedComponent
        {...props}
        filterState={{ loading, filters, error } as FilterState}
      />
    )
  }

  return AppServiceControlled
}
